<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace twofa;

use humhub\modules\admin\widgets\UserDetail;
use humhub\modules\twofa\drivers\EmailDriver;
use humhub\modules\twofa\helpers\TwofaHelper;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * "2FA: On / Off" in a user's detail of the administration's user table (HumHub 1.20)
 */
class UserDetailFactTest extends HumHubDbTestCase
{
    public function testTheFactFollowsTheUsername()
    {
        $this->becomeUser('Admin');

        $widget = new UserDetail(['user' => User::findOne(['username' => 'User1'])]);
        $keys = array_keys($widget->facts);

        $this->assertSame(array_search('username', $keys, true) + 1, array_search('twofa', $keys, true));
        $this->assertSame('2FA', $widget->facts['twofa']['label']);
        // In the "Account" part, after the username while the Username column is hidden
        $widget->columns = ['name'];
        $this->assertMatchesRegularExpression('/<h5>Account<\/h5>.*<dt>Username<\/dt>.*<dt>2FA<\/dt>/s', $widget->run());
        // Still there while the username is a column: 2FA is none
        $widget->columns = ['name', 'username'];
        $this->assertMatchesRegularExpression('/<h5>Account<\/h5>.*<dt>2FA<\/dt>/s', $widget->run());
        $this->assertStringNotContainsString('<dt>Username</dt>', $widget->run());
    }

    public function testOffWithoutAMethodAndOnWithOne()
    {
        $this->becomeUser('Admin');
        $user = User::findOne(['username' => 'User1']);

        $html = UserDetail::widget(['user' => $user]);
        $this->assertStringContainsString('<dt>2FA</dt>', $html);
        $this->assertMatchesRegularExpression(self::fact('badge', 'Off'), $html);

        TwofaHelper::getSettings($user)->set(TwofaHelper::USER_SETTING, EmailDriver::class);
        Yii::$app->getModule('user')->settings->flushContentContainer($user);

        $html = UserDetail::widget(['user' => $user]);
        $this->assertMatchesRegularExpression(self::fact('badge badge-success', 'On'), $html);
    }

    public function testOnForAUserOfAnEnforcedGroup()
    {
        $this->becomeUser('Admin');

        // The administrators' group is enforced by default
        $html = UserDetail::widget(['user' => User::findOne(['username' => 'Admin'])]);
        $this->assertMatchesRegularExpression(self::fact('badge badge-success', 'On'), $html);
    }

    /**
     * The 2FA fact's value: a badge
     */
    /**
     * The 2FA fact's badge, with these classes and text, whatever wraps it
     */
    private static function fact(string $classes, string $text): string
    {
        return '/<dt>2FA<\/dt>\s*<dd>(?:(?!<\/dd>).)*<span class="' . preg_quote($classes, '/') . '">' . preg_quote($text, '/') . '<\/span>/s';
    }
}
