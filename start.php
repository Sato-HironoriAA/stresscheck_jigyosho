<?php

    extract($_REQUEST);

    include_once('cls/FunctionCheck.php');
    include_once('cls/MessageInfo.php');
    include_once('cls/ProcNendo.php');

    $ins = MessageInfo::getInstance();
    $ins->init();
    $gblMsg = $ins->getSectionValue('global_message');
    $errMsg = $ins->getSectionValue('error_message');
    $pageName = $ins->getSectionValue('page_name');
    $dispMsg = $ins->getSectionValue('start');

    session_start();

    $errStr = "";
    $funcList = array();
    $clsAuth = new FunctionCheck();
    $funcChk = $clsAuth->check("0000");
    // ログインなし
    if ($funcChk < 0)
    {
        $errStr = $errMsg['ERR_AUTH_LOGIN'];
    }

    if ($funcChk == 0)
    {
        // 処理年度を取得
        $clsProc = new ProcNendo();
        $procNendo = $clsProc->getProcNendo();
        if ($procNendo == -1)
        {
            $errStr = "年度が取得できません。ログインし直してください。";
        }

        $compnayName = "";
        try {
            $dba = new DbAccessor();
            $dba->initialize();

            $result = $dba->getData('SELECT T2.COMPANY_NAME
                                     FROM AUTH_INFO_J T1
                                       INNER JOIN M_COMPANY T2 ON T1.COMPANY_CD = T2.COMPANY_CD
                                     WHERE T1.AUTH_ID = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                           AND T1.AUTH_NENDO = ' . $procNendo
                                   );

            $data = $dba->getFetchArray($result);
            $compnayName = $data['COMPANY_NAME'];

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
 <link rel="icon" href="./favicon.ico">
 <title><?php echo $gblMsg['TITLE']; ?></title>
 <script type="text/javascript">
 <!--
  function load_page(url)
  {
    location.href = url;
  }

<?php
    if (strlen($errStr) > 0)
    {
        echo 'alert("' . $errStr . '");';
        echo 'location.href = "index.php";';
    }
?>
 // -->
 </script>
</head>
<body>
 <table width="95%" class="m-0">
  <tr>
   <td width="20" nowrap>
    <img src="img/company_logo.gif" valign="middle" width="21" height="21" alt="">
   </td>
   <td nowrap>
    <b><?php echo $gblMsg['COMPANY']; ?></b>
   </td>
  </tr>
  <tr>
   <td colspan="2" nowrap>
    <hr color="#191970" width="100%" size="3">
   </td>
  </tr>
  <tr>
   <td class="ta-c" colspan="2" nowrap>
    <b><span class="color-1">ストレスチェック受診システム(<?php echo $compnayName; ?>)</span><span class="color-2"><?php echo '&nbsp;&nbsp;&nbsp;' . $procNendo . '年度'; ?></span></b>
   </td>
  </tr>
  <tr>
   <td colspan="2" nowrap>
    <hr color="#191970" width="100%" size="3">
   </td>
  </tr>
  </table>
  <table id="tb1" class="layout m-0" width="95%">
  <tr>
   <td class="ta-s" nowrap>
    &nbsp;<b><span size="-1"><?php echo $pageName['START']; ?></span></b>
   </td>
   <td class="ta-e" nowrap>&nbsp;<span size="-1"><a href="index.php"><?php echo $gblMsg['LOGOFF']; ?></a></span>
   </td>
  </tr>
 </table>
 <hr>
 <form name="start" method="post" onsubmit="return false;">
  <table id="tb3" class="m-0" width="60%">
   <tr height="20"></tr>
   <tr>
    <td colspan="2" class="ta-s bgcolor-1" width="200" nowrap>
     <span class="color-4"><b><?php echo $dispMsg['MSG_EXAMINEE_INFO']; ?></b></span>
    </td>
   </tr>
   <tr>
    <td width="80" nowrap>
<?php
    $id = "nodisButton";
    $disabled = "";
/*    if (!isset($funcList) || array_search('0002', $funcList) === FALSE)
    {
        $id = "disButton";
        $disabled = " disabled";
    }*/
    echo ' <input type="button" id="' . $id . '" onclick="load_page(\'' . 'examinee_main.php'. '\')" value="' . $dispMsg['BTN_EXAMINEE_LIST'] . '"' . $disabled . '>';
?>
    </td>
    <td width="150" align="left" nowrap>
     <?php echo $dispMsg['MSG_EXAMINEE_LIST_INFO']; ?>
    </td>
   </tr>
   <tr height="10"></tr>
   <tr>
    <td colspan="3" class="ta-s bgcolor-1" width="200"><span class="color-4" nowrap>
      <b><?php echo $dispMsg['MSG_CHECK_RESULT']; ?></b></span>
    </td>
   </tr>
   <tr>
   <tr>
    <td width="80" nowrap>
<?php
    $id = "nodisButton";
    $disabled = "";
/*    if (!isset($funcList) || array_search('0006', $funcList) === FALSE)
    {
        $id = "disButton";
        $disabled = " disabled";
    }*/
    echo ' <input type="button" id="' . $id . '" onclick="load_page(\'' . 'result_main.php' . '\')" value="' . $dispMsg['BTN_RESULT_LIST'] . '"' . $disabled . '>';
?>
    </td>
    <td width="150" align="left" nowrap>
     <?php echo $dispMsg['MSG_RESULT_LIST_INFO']; ?>
    </td>
   </tr>
  </table>
  <br>
  <div class="ta-c">
    <div id="footer">
        <?php echo $gblMsg['COPYRIGHT']; ?>
    </div>
  </div>
 </form>
</body>
</html>
