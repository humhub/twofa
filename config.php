<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2020 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\Application;
use humhub\components\gates\GateManager;
use humhub\modules\twofa\Events;
use humhub\modules\user\controllers\AuthController;
use humhub\modules\user\widgets\AccountSettingsMenu;
use yii\web\Controller;

return [
    'id' => 'twofa',
    'class' => 'humhub\modules\twofa\Module',
    'namespace' => 'humhub\modules\twofa',
    'events' => [
        [Application::class, Application::EVENT_BEFORE_REQUEST, [Events::class, 'onBeforeRequest']],
        [GateManager::class, GateManager::EVENT_INIT_GATES, [Events::class, 'onGateInit']],
        [AuthController::class, AuthController::EVENT_AFTER_LOGIN, [Events::class, 'onAfterLogin']],
        [Controller::class, Controller::EVENT_BEFORE_ACTION, [Events::class, 'onBeforeAction']],
        [Controller::class, Controller::EVENT_AFTER_ACTION, [Events::class, 'onAfterAction']],
        [AccountSettingsMenu::class, AccountSettingsMenu::EVENT_INIT, [Events::class, 'onProfileSettingMenuInit']],
        // The user list's action column up to HumHub 1.19 (deprecated in 1.20: a class name as
        // string, so the module keeps working once it is removed)
        ['humhub\modules\admin\grid\UserActionColumn', 'afterInitActions', [Events::class, 'onUserActionColumnAfterInitActions']],
        // The user table of HumHub 1.20 (a class name as string, so it is never loaded on 1.19)
        ['humhub\modules\admin\components\UserTable', 'init', [Events::class, 'onUserTableInit']],
        // The user detail of the user table (HumHub 1.20): "2FA: On / Off"
        ['humhub\modules\admin\widgets\UserDetail', 'init', [Events::class, 'onUserDetailInit']],
    ],
];
