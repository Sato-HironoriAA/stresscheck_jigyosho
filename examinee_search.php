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

        try {
            $dba = new DbAccessor();
            $dba->initialize();

            // 当年度を取得
            $nendo = $procNendo;

            $whereStr = ' WHERE COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"';

            $result = $dba->getData('SELECT COMPANY_NAME
                                     FROM M_COMPANY'
                                     . $whereStr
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
 <link type="text/css" href="https://ajax.googleapis.com/ajax/libs/jqueryui/1/themes/redmond/jquery-ui.css" rel="stylesheet" />
 <link rel="stylesheet" type="text/css" href="css/scheck_base.css">
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1/jquery.min.js"></script>
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1/jquery-ui.min.js"></script>
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1/i18n/jquery.ui.datepicker-ja.min.js"></script>
 <title>ストレスチェック受診システム</title>
 <script type="text/javascript">
 <!--
  jQuery( function() {
     jQuery( '.calender' ) . datepicker( {
         showOn: "button",
         buttonImage: "js/calendar.png",
         buttonImageOnly: true,
         changeMonth: true,
         changeYear: true
     } );
  } );

  function fnInit()
  {
    var obj = window.opener.document.examinee_list;
    var obj2 = document.examinee_search;

    obj2.txt_busyo_nm.value = obj.busyo_nm.value;
    obj2.txt_analyze_nm.value = obj.analyze_nm.value;
    obj2.txt_name.value = obj.name.value;
    obj2.txt_kname.value = obj.kname.value;
    obj2.sel_sex.selectedIndex = fnSelectInit(obj.sex.value, "0");
    obj2.dt_ymd.value = obj.bymd.value;
    obj2.sel_examine.selectedIndex = fnSelectInit(obj.examine.value, "0");
    obj2.sel_status.selectedIndex = fnSelectInit(obj.status.value, "0");

    obj2.sel_busyo_ptn.selectedIndex = fnSelectInit(obj.busyo_ptn.value, "0");
    obj2.sel_analyze_ptn.selectedIndex = fnSelectInit(obj.analyze_ptn.value, "0");
    obj2.sel_name_ptn.selectedIndex = fnSelectInit(obj.name_ptn.value, "0");
    obj2.sel_kname_ptn.selectedIndex = fnSelectInit(obj.kname_ptn.value, "0");
  }

  function fnSelectInit(val, init)
  {
    if (val.length == "0")
    {
      return init;
    }
    else
    {
      return val;
    }
  }

  function fnSearch()
  {
    var obj = window.opener.document.examinee_list;
    var obj2 = document.examinee_search;

    obj.busyo_nm.value = obj2.txt_busyo_nm.value;
    obj.analyze_nm.value = obj2.txt_analyze_nm.value;
    obj.name.value = obj2.txt_name.value;
    obj.kname.value = obj2.txt_kname.value
    obj.bymd.value = obj2.dt_ymd.value;
    obj.sex.value = obj2.sel_sex.value;
    obj.examine.value = obj2.sel_examine.value;
    obj.status.value = obj2.sel_status.value;

    obj.busyo_ptn.value = obj2.sel_busyo_ptn.value;
    obj.analyze_ptn.value = obj2.sel_analyze_ptn.value;
    obj.name_ptn.value = obj2.sel_name_ptn.value;
    obj.kname_ptn.value = obj2.sel_kname_ptn.value;

    returnValue = 1;
    window.opener.document.examinee_list.submit();
    window.close();
  }

  function fnCancel()
  {
    returnValue = 0;
    window.open('about:blank','_self').close();
  }

<?php
    if (strlen($errStr) > 0)
    {
        echo 'alert("' . $errStr . '");';
        echo 'window.open(\'' . 'about:blank' . '\',\'' . '_self\'' . ').close();';
    }
?>
 // -->
 </script>
</head>
<body onLoad="fnInit();">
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
    &nbsp;<span size="-1"><b>検索条件</b></span>
   </td>
  </tr>
 </table>
 <hr>
 <form name="examinee_search" method="post" onsubmit="return false;">
  <table id="main" class="m-0" width="95%">
   <tr>
    <td width="120" class="ta-e">部署名：</td>
    <td>
     <input type="text" name="txt_busyo_nm" value="">
     <select name="sel_busyo_ptn">
      <option value="0">前方一致</option>
      <option value="1">後方一致</option>
      <option value="2">含まれる</option>
      <option value="3">完全一致</option>
     </select>
    </td>
   </tr>
   <tr>
    <td width="120" class="ta-e">分析グループ：</td>
    <td>
     <input type="text" name="txt_analyze_nm" value="">
     <select name="sel_analyze_ptn">
      <option value="0">前方一致</option>
      <option value="1">後方一致</option>
      <option value="2">含まれる</option>
      <option value="3">完全一致</option>
     </select>
    </td>
   </tr>
   <tr>
    <td width="120" class="ta-e">氏名：</td>
    <td>
     <input type="text" name="txt_name" value="">
     <select name="sel_name_ptn">
      <option value="0">前方一致</option>
      <option value="1">後方一致</option>
      <option value="2">含まれる</option>
      <option value="3">完全一致</option>
     </select>
    </td>
   </tr>
   <tr>
    <td width="120" class="ta-e">氏名カナ：</td>
    <td>
     <input type="text" name="txt_kname" value="">
     <select name="sel_kname_ptn">
      <option value="0">前方一致</option>
      <option value="1">後方一致</option>
      <option value="2">含まれる</option>
      <option value="3">完全一致</option>
     </select>
    </td>
   </tr>
   <tr>
    <td width="120" class="ta-e">性別：</td>
    <td>
     <select name="sel_sex">
      <option value="0"></option>
      <option value="1">男</option>
      <option value="2">女</option>
     </select>
    </td>
   </tr>
   <tr>
    <td width="120" class="ta-e">生年月日：</td>
    <td>
     <input type="text" name="dt_ymd" maxlength="10" size="10" value="" class="calender">
    </td>
   </tr>
   <tr>
    <td width="100" align="right">受診意思：</td>
    <td>
     <select name="sel_examine">
      <option value="0"></option>
      <option value="1">しない</option>
      <option value="2">する</option>
     </select>
    </td>
   </tr>
   <tr>
    <td width="120" class="ta-e">受診状況：</td>
    <td>
     <select name="sel_status">
      <option value="0"></option>
      <option value="1">未受診</option>
      <option value="2">受診中</option>
      <option value="3">受診完</option>
     </select>
    </td>
   </tr>
  </table>
  <br><br>
  <table id="main" class="m-0" width="60%">
   <tr>
    <td class="ta-c" nowrap>
     <input type="button" id="nodisButton" onclick="fnSearch();" value="検索">
    </td>
    <td class="ta-c" nowrap>
     <input type="button" id="nodisButton" onclick="fnCancel();" value="キャンセル">
    </td>
   </tr>
  </table>
  <br>
  <div class="ta-c">
    <div id="footerFixed">
      <?php echo $gblMsg['COPYRIGHT']; ?>
    </div>
  </div>
 </form>
</body>
</html>
