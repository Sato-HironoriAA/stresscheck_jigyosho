<?php

    extract($_REQUEST);

    include_once('cls/ScheckAuth.php');
    include_once('cls/MessageInfo.php');
    include_once('cls/Parameter.php');
    include_once('cls/AuthCrypt.php');

    session_start();

    $ins = MessageInfo::getInstance();
    $ins->init();
    $gblMsg = $ins->getSectionValue('global_message');
    $errMsg = $ins->getSectionValue('error_message');
    $dispMsg = $ins->getSectionValue('login');

    // パラメータ取得
    $pamObj = new Parameter($_GET, $_POST);
    $mode = $pamObj->getParameter('mode');
    $userId = $pamObj->getParameter('userid');
    $password = $pamObj->getParameter('password');
    $procNendo = $pamObj->getParameter('sel_nendo');

    $ua = $_SERVER['HTTP_USER_AGENT'];
    if(strstr($ua, 'Trident') || strstr($ua, 'MSIE'))
    {
        header("Location:../scheck-ie");
        exit;
    }

    // 現年度を取得
    $touNendo = date('m') > 3 ? date('Y') : date('Y') - 1;

    $errStr = "";
    if (strlen($mode) > 0)
    {
        // 認証
        $clsAuth = new ScheckAuth();
        $authId = $clsAuth->authentication($userId, $password);

        // 認証成功
        if (strlen($authId) > 0)
        {
            $cdate = date("Y/m/d H:i:s", date("U"));
            $ipadrs = $_SERVER["REMOTE_ADDR"];

            $filnam = "access.log";
            $fp = fopen($filnam,"a");
            $wrData = $cdate . " " . $ipadrs . " " . $userId . " [ログイン成功]\r\n";
            fwrite($fp, $wrData);
            fclose($fp);

            // セッションに認証情報を格納
            $_SESSION["PHP_AUTH_USER"] = $userId;

            $_SESSION['proc_nendo'] = $procNendo;

            // 受診者情報一覧画面へ遷移
            header("HTTP/1.1 301 Moved Permanently");
            header("Location: start.php");
            exit;
        }
        // 認証失敗
        else
        {
            $cdate = date("Y/m/d H:i:s", date("U"));
            $ipadrs = $_SERVER["REMOTE_ADDR"];

            $filnam = "access.log";
            $fp = fopen($filnam,"a");
            $wrData = $cdate . " " . $ipadrs . " " . $userId . " [ログイン失敗]\r\n";
            fwrite($fp, $wrData);
            fclose($fp);

            $errStr = $errMsg['ERR_LOGIN'];
        }
    }
    else
    {
        if (isset($_SESSION))
        {
            $_SESSION = array();
            if (isset($_COOKIE[session_name()])) {
                setcookie(session_name(), '', time()-42000, '/');
            }
            session_destroy();
        }

        try {
            $dba = new DbAccessor();
            $dba->initialize();

            // システム当年度を取得
            $result = $dba->getData('SELECT NENDO FROM M_NENDO WHERE TONEN_FLG = 1');
            $data = $dba->getFetchArray($result);
            $nendo = $data['NENDO'];

            if ($nendo != $touNendo)
            {
                $result = $dba->updateData('UPDATE M_NENDO
                                                SET TONEN_FLG = 0');

                $result = $dba->updateData('UPDATE M_NENDO
                                                SET TONEN_FLG = 1
                                            WHERE NENDO =' . $touNendo);
            }

            $dba->close();
        } catch (Exception $e) { 
          echo $e->getMessage();
        }
    }
?>
<!DOCTYPE html>
<head>
 <meta http-equiv="content-type" content="text/html;charset=utf-8">
 <link rel="stylesheet" type="text/css" href="css/scheck_base.css">
 <title><?php echo $gblMsg['TITLE']; ?></title>
</head>
<body>

<!-- ヘルプ追加済みヘッダー -->
<table width="95%" class="m-0">
  <tr>
    <td width="30" nowrap>
      <img src="img/company_logo.gif" valign="middle" width="25" height="25" alt="">
    </td>
    <td>
      <b><?php echo $gblMsg['COMPANY']; ?></b>
    </td>

    <!-- ★ help.html を別ウィンドウで開く -->
    <td style="text-align:right;">
      <a href="help.html" target="_blank" id="nodisButtonW2">ヘルプ</a>
    </td>
  </tr>
</table>

<hr color="#191970" width="calc( 100% - 2px )" size="3">
<h2 class="ta-c"><span class="color-1"><?php echo $gblMsg['TITLE_SUB']; ?></span></h2>
<hr color="#191970" width="calc( 100% - 2px )" size="3">
<br>

<form name="authentication" method="post" action="index.php">
<table class="m-0">
   <tr>
    <td class="ta-s" width="300">
<?php
    $stop = 0;
    $disabled = "";
    $disabledId = "nodisButton";

    try {
        $dba = new DbAccessor();
        $dba->initialize();

        $result = $dba->getData('SELECT COUNT(*)
                                 FROM MAINTENANCE_INFO
                                 WHERE STR_TO_DATE(concat(STOP_DATE_FROM, " " , STOP_TIME_FROM, ":00:00"), "%Y-%m-%d %T")<= STR_TO_DATE("' . date("Y-m-d H:i:s", time()) . '", "%Y-%m-%d %T") 
                                     AND STR_TO_DATE(concat(STOP_DATE_TO, " " , STOP_TIME_TO, ":00:00"), "%Y-%m-%d %T") >= STR_TO_DATE("' . date("Y-m-d H:i:s", time()) . '", "%Y-%m-%d %T")'
                               );

        $data = $dba->getFetchArray($result);
        if ($data[0] > 0)
        {
            $stop = 1;
            echo '  <span size="3" class="color-2"><b>メンテナンス中のため、利用できません。</b></span>';
        }
        else
        {
            $result = $dba->getData('SELECT INFO_STR
                                     FROM MAINTENANCE_INFO
                                     WHERE "' . date("Y-m-d", time()) . '" BETWEEN INFO_FROM AND INFO_TO'
                                   );

            $data = $dba->getFetchArray($result);
            if (isset($data['INFO_STR']) && strlen($data['INFO_STR']) > 0)
            {
                echo '<span size="3" class="color-3""><b>' . $data['INFO_STR'] . '</b></span>';
            }
        }

        $dba->close();
    } catch (Exception $e) { 
      echo $e->getMessage();
    }

    if ($stop == 1)
    {
        $disabled = " disabled";
        $disabledId = "disButton";
    }
?>
    </td>
   </tr>
  </table>
  <br>
  <div class="ta-c">
    <?php echo $dispMsg['MSG_INPUT_AUTH']; ?>
  </div>
  <table class="m-0">
   <tr>
    <td colspan="3" class="ta-c bgcolor-1" width="300"><span class="color-4" nowrap>
      <b><?php echo $dispMsg['MSG_LOGIN']; ?></b></span>
    </td>
   </tr>
   <tr>
    <td width="110" nowrap>
     <span size="-1"><?php echo $dispMsg['MSG_USER_ID']; ?></span><span size="-2"></span>
    </td>
    <td width=150 nowrap>
    <input name="userid" type="text" tabindex=1 style="ime-mode: disabled" autocomplete="off" size=23 value="<?php echo $userId ?>" <?php echo $disabled; ?>>
    </td>
   </tr>
   <tr>
    <td width="110" nowrap>
     <span size="-1"><?php echo $dispMsg['MSG_PASSWD']; ?></span><span size="-2"></span>
    </td>
    <td width=150 nowrap>
     <input name="password" type="password" tabindex=2 style="ime-mode: disabled" autocomplete="off" size=23 maxlength="8" <?php echo $disabled; ?>>
    </td>
    <td valign="top">
    </td>
   </tr>
   <tr>
    <td width="110" nowrap>
     <span size="-1">年度</span><span size="-2"></span>
    </td>
    <td width="150" nowrap>
     <select name="sel_nendo" <?php echo $disabled; ?>>
<?php
    try { 
        $dba = new DbAccessor();
        $dba->initialize();

        $result = $dba->getData('SELECT NENDO FROM M_NENDO WHERE NENDO <= ' . ($touNendo + 1) . ' ORDER BY NENDO');

        while ($data = $dba->getFetchArray($result))
        {
            $nendo = $data['NENDO'];
            $selected = "";
            if ($nendo == $touNendo)
            {
                $selected = " selected";
            }
            echo '  <option value="' . $nendo . '"' . $selected . '>' . $nendo . '</option>';
        }

        $dba->close();
    } catch (Exception $e) { 
      echo $e->getMessage();
    }
?>
     </select>
    </td>
    <td valign="top">
    </td>
   </tr>
   <tr>
    <td colspan="2" class="ta-c">
     <span style="color:#ff0000;"><?php echo $errStr ?></span>
    </td>
   </tr>
  </table>
  <br>
  <div class="ta-c">
    <input type="submit" id="<?php echo $disabledId; ?>" value="<?php echo $dispMsg['BTN_LOGIN']; ?>" <?php echo $disabled; ?>>
    <input type="hidden" id="nodisButton" name="mode" value="1">
    <br>
    <div id="footer">
        <?php echo $gblMsg['COPYRIGHT']; ?>
    </div>
  </div>
  <br>
  <table width="90%" border="0" cellpadding="2" cellspacing="0" title="このマークは、ウェブサイトを安心してご利用いただける安全の証です。" border=1>
   <tr>
    <td width="135" align="right" valign="top"></td><td width="135" align="right" valign="top">
<div id="DigiCertClickID_50kOY0BW"></div>

<script type="text/javascript">
	var __dcid = __dcid || [];
	__dcid.push({"cid":"DigiCertClickID_50kOY0BW","tag":"50kOY0BW","seal_format":"dynamic"});
	(function(){var cid=document.createElement("script");cid.async=true;cid.src="//seal.digicert.com/seals/cascade/seal.min.js";var s = document.getElementsByTagName("script");var ls = s[(s.length - 1)];ls.parentNode.insertBefore(cid, ls.nextSibling);}());
</script><br /></td>
   </tr>
  </table>
 </form>
</body>
</html>