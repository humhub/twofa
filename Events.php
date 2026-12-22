<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2020 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\twofa;

use humhub\components\gates\GateInitEvent;
use humhub\helpers\ControllerHelper;
use humhub\modules\admin\controllers\UserController as AdminUserController;
use humhub\modules\admin\grid\UserActionColumn;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\twofa\components\TwofaGate;
use humhub\modules\twofa\helpers\TwofaHelper;
use humhub\modules\twofa\helpers\TwofaUrl;
use humhub\modules\user\controllers\AuthController;
use humhub\modules\user\events\UserEvent;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\AccountMenu;
use humhub\modules\user\widgets\AccountSettingsMenu;
use humhub\widgets\bootstrap\Badge;
use humhub\widgets\DataTableRecordDetail;
use humhub\widgets\menu\MenuLink;
use Yii;
use yii\helpers\Url;
use yii\web\Controller;

class Events
{
    /**
     * @inheritdoc
     */
    public static function onBeforeRequest()
    {
        try {
            static::registerAutoloader();
        } catch (\Throwable $e) {
            Yii::error($e);
        }
    }

    /**
     * Register composer autoloader
     */
    public static function registerAutoloader()
    {
        $autoloaderFilePath = Yii::getAlias('@twofa/vendor/autoload.php');
        if (file_exists($autoloaderFilePath)) {
            require $autoloaderFilePath;
        }
    }

    /**
     * Registers the user gates of this module (see core docs/develop/user-gates.md).
     * The gate replaces the former request interception of this handler.
     *
     * @since 1.4
     */
    public static function onGateInit(GateInitEvent $event): void
    {
        $event->manager->register(new TwofaGate());
    }

    /**
     * Remembers the originating user of an admin "Impersonate" action, so the 2FA
     * session state can be restored correctly.
     *
     * @param $event
     */
    public static function onBeforeAction($event): void
    {
        /** @var Controller $controller */
        $controller = $event->sender;

        if (self::isImpersonateAction($controller)) {
            Yii::$app->session->set('twofa.switchedUserId', Yii::$app->user->id);
        }
    }

    /**
     * Check if currently action "Impersonate" is called
     *
     * @param $controller Controller
     * @return bool
     */
    protected static function isImpersonateAction($controller): bool
    {
        return ($controller instanceof AdminUserController)
            && isset($controller->action)
            && $controller->action->id === 'impersonate'
            && Yii::$app->user->can(ManageUsers::class);
    }

    /**
     * Clear temp user ID which was used for administration action "Impersonate"
     *
     * @param $event
     */
    public static function onAfterAction($event)
    {
        if ($event->sender instanceof AuthController && $event->sender->action->id == 'logout') {
            TwofaHelper::resetSessionStatus();
            Yii::$app->session->remove('twofa.switchedUserId');
        }
    }

    /**
     * Set flag after login to user who need 2fa
     *
     * @param $event
     * @throws \Throwable
     */
    public static function onAfterLogin($event)
    {
        TwofaHelper::resetSessionStatus();
        TwofaHelper::enableVerifying();
    }

    /**
     * Add menu to edit module setting per current User
     *
     * @param UserEvent $event
     */
    public static function onProfileSettingMenuInit($event)
    {
        if (Yii::$app->user->isGuest) {
            return;
        }

        $menuRoute = explode('/', trim(TwofaUrl::ROUTE_USER_SETTINGS, '/'));
        $isActiveMenu = ControllerHelper::isActivePath($menuRoute[0], $menuRoute[1]);

        /* @var AccountSettingsMenu $menu */
        $menu = $event->sender;

        $menu->addEntry(new MenuLink([
            'label' => Yii::t('TwofaModule.base', 'Two-Factor Authentication'),
            'url' => Yii::$app->user->identity->createUrl(TwofaUrl::ROUTE_USER_SETTINGS),
            'isActive' => $isActiveMenu,
            'sortOrder' => 300,
        ]));

        if ($isActiveMenu) {
            AccountMenu::markAsActive('account-settings-settings');
        }
    }

    public static function onUserActionColumnAfterInitActions($event): void
    {
        if (!Yii::$app->user->can(ManageUsers::class)) {
            return;
        }

        /** @var UserActionColumn $actionColumn */
        $actionColumn = $event->sender;

        if (empty($actionColumn->actions) || !is_array($actionColumn->actions)) {
            return;
        }

        $resetLabel = Yii::t('TwofaModule.base', 'Reset two-factor authentication');
        if (isset($actionColumn->actions[$resetLabel])) {
            return;
        }

        $actions = [];
        $inserted = false;

        foreach ($actionColumn->actions as $actionTitle => $action) {
            $actions[$actionTitle] = $action;

            if (!$inserted && $actionTitle === Yii::t('base', 'Edit')) {
                $actions[$resetLabel] = [
                    '/twofa/admin/reset-user',
                    'returnUrl' => Yii::$app->request->url,
                    'linkOptions' => [
                        'data-action-method' => 'post',
                        'data-action-confirm-header' => Yii::t('TwofaModule.base', '<strong>Confirm</strong> two-factor authentication reset'),
                        'data-action-confirm' => Yii::t('TwofaModule.base', 'This will remove the current two-factor authentication setup for this user. They will need to configure it again on the next login.'),
                        'data-action-confirm-text' => $resetLabel,
                    ],
                ];
                $inserted = true;
            }
        }

        if ($inserted) {
            $actionColumn->actions = $actions;
        }
    }

    /**
     * Offers "Reset two-factor authentication" on the rows of the administration's user table
     * (HumHub 1.20, `humhub\modules\admin\components\UserTable`), after "Edit".
     */
    public static function onUserTableInit($event): void
    {
        /** @var \humhub\components\table\DataTable $table */
        $table = $event->sender;
        $label = Yii::t('TwofaModule.base', 'Reset two-factor authentication');

        $table->addAction(new \humhub\components\table\RowAction(
            'twofa-reset',
            $label,
            \humhub\components\table\RowAction::KIND_POST,
            // The action's URL is built in the table's API request: back to the list page itself.
            static fn(User $user) => ['/twofa/admin/reset-user', 'id' => $user->id, 'returnUrl' => Url::to(['/admin/user/list'])],
            confirm: Yii::t('TwofaModule.base', 'This will remove the current two-factor authentication setup for this user. They will need to configure it again on the next login.'),
            visible: static fn(User $user) => $user->status != User::STATUS_SOFT_DELETED && self::canResetUser($user),
            sortOrder: 150,
        ));
    }

    /**
     * Adds "2FA: On / Off" after the username to a user's detail in the administration's user
     * table (HumHub 1.20, `humhub\modules\admin\widgets\UserDetail`): on when the user set up
     * an enabled method or is in a group 2FA is enforced for.
     */
    public static function onUserDetailInit($event): void
    {
        /** @var \humhub\modules\admin\widgets\UserDetail $detail */
        $detail = $event->sender;
        $detail->facts = DataTableRecordDetail::insertAfter($detail->facts, 'username', ['twofa' => [
            'label' => Yii::t('TwofaModule.base', '2FA'),
            // In the account's part, also when another module removed the username
            'section' => 'account',
            'html' => (string)(empty(TwofaHelper::getDriverSetting($detail->user))
                ? Badge::neutral(Yii::t('TwofaModule.base', 'Off'))
                : Badge::success(Yii::t('TwofaModule.base', 'On'))),
        ]]);
    }

    public static function canResetUser(User $user): bool
    {
        return Yii::$app->user->can(ManageUsers::class)
            && (Yii::$app->user->isAdmin() || !$user->isSystemAdmin());
    }
}
