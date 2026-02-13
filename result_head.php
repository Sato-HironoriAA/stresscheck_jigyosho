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
    $dispMsg = $ins->getSectionValue('result_list');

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
                                     WHERE T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"'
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
  function fnSearchChange()
  {
    var obj = document.result_head;
  
    var ret = window.showModalDialog("result_search2.php",
                                     this,
                                     "dialogWidth=500px; dialogHeight=400px;"
                                    );

    if (ret == 1)
    {
      fnSearch();
    }
  }

  function fnSearch()
  {
    var obj = document.result_head;
    var obj2 = parent.frame2.result_list;

    obj2.company_nm.value = obj.company_nm.value;
    obj2.busyo_nm.value = obj.busyo_nm.value;
    obj2.name.value = obj.name.value;
    obj2.kname.value = obj.kname.value;

    obj2.company_ptn.value = obj.company_ptn.value;
    obj2.busyo_ptn.value = obj.busyo_ptn.value;
    obj2.name_ptn.value = obj.name_ptn.value;
    obj2.kname_ptn.value = obj.kname_ptn.value;

    obj2.bymd.value = obj.bymd.value;

    obj2.txt_page_no.value = 1;
    obj2.company_sort.value = "";
    obj2.busyo_sort.value = "";
    obj2.stress_status_sort.value = "";
    obj2.doctor_judge_sort.value = "";
    obj2.result_print_sort.value = "";
    obj2.result_consent_sort.value = "";
    obj2.method = "post";
    obj2.action = "result_list.php";
    obj2.target = "frame2";
    obj2.submit();
  }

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
    &nbsp;<span size="-1"><a href="start.php" target="_parent"><?php echo $pageName['START']; ?></a> >&nbsp;<b><?php echo $pageName['RESULT_LIST']; ?></b></span>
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

 <form name="result_head" method="post" onsubmit="return false;">
  <input type="hidden" name="company_nm" value="">
  <input type="hidden" name="busyo_nm" value="">
  <input type="hidden" name="name" value="">
  <input type="hidden" name="kname" value="">
  <input type="hidden" name="company_ptn" value="">
  <input type="hidden" name="busyo_ptn" value="">
  <input type="hidden" name="name_ptn" value="">
  <input type="hidden" name="kname_ptn" value="">
  <input type="hidden" name="bymd" value="">
  <input type="hidden" name="del_check" value="">
 </form>
</body>
</html>