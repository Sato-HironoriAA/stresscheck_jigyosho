<?php

    extract($_REQUEST);

    include_once('cls/DbAccessor.php');
    include_once('cls/MessageInfo.php');
    include_once('cls/FunctionCheck.php');
    include_once('cls/Parameter.php');
    include_once('cls/Company.php');
    include_once('cls/ProcNendo.php');

    $ins = MessageInfo::getInstance();
    $ins->init();
    $gblMsg = $ins->getSectionValue('global_message');
    $errMsg = $ins->getSectionValue('error_message');
    $pageName = $ins->getSectionValue('page_name');
    $dispMsg = $ins->getSectionValue('examinee_list');

    session_start();

    $errStr = "";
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
 <title></title>
 <script type="text/javascript">
 <!--
<?php
    if (strlen($errStr) > 0)
    {
        echo 'alert("' . $errStr . '");';
        echo 'top.location.href = "index.php";';
    }
?>
 // -->
 </script>
</head>
<body>
 <table width="95%" class="m-0">
  <tr>
   <td width="20" nowrap>
    <a href="start.php" target="_parent"><img src="img/company_logo.gif" valign="middle" width="21" height="21" alt=""></a>
   </td>
   <td nowrap>
    <b><a href="start.php" target="_parent" style="text-decoration: none; color: #000000;"><?php echo $gblMsg['COMPANY']; ?></a></b>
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
    &nbsp;<span size="-1"><a href="start.php" target="_parent"><?php echo $pageName['START']; ?></a> >&nbsp;<b><?php echo $pageName['EXAMINEE_LIST']; ?></b></span>
   </td>

   <!-- ヘルプ追加（右上） -->
   <td class="ta-e" nowrap>
    <span size="-1">
        <a href="help.html" target="_blank" id="nodisButtonS">ヘルプ</a>
        &nbsp;&nbsp;
        <a href="index.php" target="_parent"><?php echo $gblMsg['LOGOFF']; ?></a>
    </span>
   </td>
  </tr>
 </table>

 <form name="examinee_head" method="post" onsubmit="return false;">
  <input type="hidden" name="company_cd" value="<?php echo $companyCd; ?>">
  <input type="hidden" name="srh_company_nm" value="">
  <input type="hidden" name="srh_busyo_nm" value="">
  <input type="hidden" name="company_ptn" value="">
  <input type="hidden" name="busyo_ptn" value="">
 </form>
</body>
</html>