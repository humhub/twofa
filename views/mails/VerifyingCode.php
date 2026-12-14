<?php

use humhub\helpers\MailStyleHelper;
use humhub\modules\user\models\User;
use yii\helpers\Html;

/** @var string $code */
/** @var User $user */

$colorPrimary = MailStyleHelper::getColorPrimary();

?>

<tr>
    <td align="center" valign="top" class="fix-box">

        <!-- start  container width 600px -->
        <table width="600" align="center" border="0" cellspacing="0" cellpadding="0" class="container"
               style="background-color: <?= MailStyleHelper::getBackgroundColorMain() ?>; ">

            <tr>
                <td valign="top">

                    <!-- start container width 560px -->
                    <table width="540" align="center" border="0" cellspacing="0" cellpadding="0" class="full-width"
                           style="background-color:<?= MailStyleHelper::getBackgroundColorMain() ?>;">

                        <!-- start text content -->
                        <tr>
                            <td valign="top">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                                    <tr>
                                        <td valign="top" width="auto" align="center">
                                            <!-- start button -->
                                            <table border="0" align="center" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td width="auto" align="center" valign="middle" height="28"
                                                        style="background-color: <?= MailStyleHelper::getBackgroundColorMain() ?>; background-clip: padding-box; font-size: 26px; font-family: <?= MailStyleHelper::getFontFamily() ?>; text-align: center; font-weight: 300; padding-left: 18px; padding-right: 18px; ">
                                                        <span style="color: <?= MailStyleHelper::getTextColorHighlight() ?>; font-weight: 300;">
                                                            <?= Yii::t('TwofaModule.base', 'Your login verification code'); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            </table>
                                            <!-- end button -->
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <!-- end text content -->

                    </table>
                    <!-- end  container width 560px -->

                </td>
            </tr>
        </table>
        <!-- end  container width 600px -->
    </td>
</tr>

<tr>
    <td align="center" valign="top" class="fix-box">

        <!-- start  container width 600px -->
        <table width="600" align="center" border="0" cellspacing="0" cellpadding="0" class="container"
               style="background-color: <?= MailStyleHelper::getBackgroundColorMain() ?>; border-bottom-left-radius: 4px; border-bottom-right-radius: 4px;">

            <tr>
                <td valign="top">

                    <!-- start container width 560px -->
                    <table width="540" align="center" border="0" cellspacing="0" cellpadding="0" class="full-width"
                           style="background-color:<?= MailStyleHelper::getBackgroundColorMain() ?>;">

                        <!-- start text content -->
                        <tr>
                            <td valign="top">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0" align="left">


                                    <!-- start text content -->
                                    <tr>
                                        <td valign="top">
                                            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">

                                                <!--start space height -->
                                                <tr>
                                                    <td height="30"></td>
                                                </tr>
                                                <!--end space height -->

                                                <tr>
                                                    <td style="font-size: 14px; line-height: 22px; font-family: <?= MailStyleHelper::getFontFamily() ?>; color: <?= MailStyleHelper::getTextColorMain() ?>; font-weight: 300; text-align: center; ">
                                                        <?= Yii::t('TwofaModule.base', 'Hello {displayName}!', ['{displayName}' => Html::encode($user->displayName)]) ?>
                                                        <br><br>
                                                        <?= Yii::t('TwofaModule.base', 'Your account is secured by a two-factor authentication system. Please use the following code to proceed.'); ?>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td height="24"></td>
                                                </tr>

                                                <!-- start code -->
                                                <tr>
                                                    <td align="center">
                                                        <table border="0" cellspacing="0" cellpadding="0" align="center">
                                                            <tr>
                                                                <?php // Monospace tells l, I, 1, O and 0 apart; the right padding is smaller by the letter spacing after the last character ?>
                                                                <td style="background-color: <?= MailStyleHelper::getBackgroundColorPage() ?>; border-radius: 8px; padding: 16px 22px 16px 28px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', 'Courier New', monospace; font-size: 32px; line-height: 40px; font-weight: bold; letter-spacing: 6px; color: <?= $colorPrimary ?>; text-align: center;">
                                                                    <?= Html::encode($code) ?>
                                                                </td>
                                                            </tr>
                                                        </table>
                                                    </td>
                                                </tr>
                                                <!-- end code -->

                                                <tr>
                                                    <td height="24"></td>
                                                </tr>

                                                <tr>
                                                    <td style="font-size: 13px; line-height: 20px; font-family: <?= MailStyleHelper::getFontFamily() ?>; color: <?= MailStyleHelper::getTextColorSoft() ?>; font-weight: 300; text-align: center; ">
                                                        <?= Yii::t('TwofaModule.base', 'Date and time:'); ?>
                                                        <?= Yii::$app->formatter->asDatetime(time()); ?>
                                                    </td>
                                                </tr>

                                                <!--start space height -->
                                                <tr>
                                                    <td height="30"></td>
                                                </tr>
                                                <!--end space height -->

                                            </table>
                                        </td>
                                    </tr>
                                    <!-- end text content -->

                                </table>
                            </td>
                        </tr>
                        <!-- end text content -->

                    </table>
                    <!-- end  container width 560px -->
                </td>
            </tr>
        </table>
        <!-- end  container width 600px -->
    </td>
</tr>
