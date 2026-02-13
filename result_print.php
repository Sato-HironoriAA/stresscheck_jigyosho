<?php

    extract($_REQUEST);

    include_once('cls/DbAccessor.php');
    include_once('cls/MessageInfo.php');
    include_once('cls/FunctionCheck.php');
    include_once('cls/Parameter.php');
    include_once('cls/ProcNendo.php');

    $ins = MessageInfo::getInstance();
    $ins->init();
    $gblMsg = $ins->getSectionValue('global_message');
    $errMsg = $ins->getSectionValue('error_message');
    $pageName = $ins->getSectionValue('page_name');
    $dispMsg = $ins->getSectionValue('result_print');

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

        if (strlen($errStr) == 0)
        {
            // パラメータ取得
            $pamObj = new Parameter($_GET, $_POST);
            $authId = rawurldecode($pamObj->getParameter('auth_id'));
            $busyoCdS = $pamObj->getParameter('busyo_cd_s');
            $busyoCdE = $pamObj->getParameter('busyo_cd_e');
            $editMode = $pamObj->getParameter('edit_mode');
            $printMode[0] = 1;
            $printMode[1] = $pamObj->getParameter('chk_print_consent');
            $printMode[2] = $pamObj->getParameter('chk_print_examination');
            $printMode[3] = "1";
            $printMode[4] = $pamObj->getParameter('chk_print_group');
            $goBack = $pamObj->getParameter('go_back');
            $pageNo = $pamObj->getParameter('txt_page_no');
            $busyoNmSort = $pamObj->getParameter('busyo_nm_sort');
            $printSts = $pamObj->getParameter('print_sts');

            $nendo = $procNendo;
            $printCnt = 0;
            if (strlen($authId) == 0)
            {
                try {
                    $dba = new DbAccessor();
                    $dba->initialize();

                    // 受診しない非表示フラグ取得
                    $result = $dba->getData('SELECT RESULT_CONSENT_FLG
                                             FROM  AUTH_INFO_J
                                             WHERE AUTH_NENDO = ' . $nendo . '
                                                 AND COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"'
                                             );

                    $data = $dba->getFetchArray($result);
                    $resultConsentFlg = $data['RESULT_CONSENT_FLG'];

                    $whereStr = ' WHERE T2.EXAMINEE_NENDO = ' . $nendo;
                    $whereStr .= ' AND T2.EXAMINEE_DEL_FLG = 0';
                    $whereStr .= ' AND T2.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"';
                    $whereStr .= ' AND T2.IS_EXAMINE = 1';
                    $whereStr .= ' AND T2.EXAMINATION_STATUS_CD = "0002"';
                    $whereStr .= ' AND T2.IS_EXAMINE_PAPER = 2';
                    if ($resultConsentFlg == 1)
                    {
                        $whereStr .= ' AND T1.RESULT_OK_FLG = 1';
                    }

                    if (strlen($busyoCdS) > 0 && strlen($busyoCdE) > 0)
                    {
                        if ($busyoCdS > $busyoCdE)
                        {
                            $whereStr .= ' AND T2.BUMON_CD BETWEEN "' . $busyoCdE . '" AND "' . $busyoCdS . '"';
                        }
                        else
                        {
                            $whereStr .= ' AND T2.BUMON_CD BETWEEN "' . $busyoCdS . '" AND "' . $busyoCdE . '"';
                        }
                    }
                    if (strlen($printSts) > 0)
                    {
                        if ($printSts == "1")
                        {
                            $whereStr .= ' AND T1.RESULT_PRINT_FLG = 0';
                        }
                        else if ($printSts == "2")
                        {
                            $whereStr .= ' AND T1.RESULT_PRINT_FLG = 1';
                        }
                    }

                    $result = $dba->getData('SELECT COUNT(*)
                                             FROM CHECK_RESULT_INFO T1
                                                     INNER JOIN EXAMINEE_INFO T2 ON T1.AUTH_INFO = T2.AUTH_INFO
                                                     INNER JOIN M_COMPANY T3 ON T2.COMPANY_CD = T3.COMPANY_CD'
                                             . $whereStr);

                    $data = $dba->getFetchArray($result);
                    $printCnt = $data[0];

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
            else
            {
                try { 
                    $dba = new DbAccessor();
                    $dba->initialize();

                    $result = $dba->getData('SELECT T1.NAME,
                                                    T2.BUMON_NAME
                                             FROM EXAMINEE_INFO T1 
                                                     INNER JOIN M_BUMON T2 ON T1.COMPANY_CD = T2.COMPANY_CD AND T1.BUMON_CD = T2.BUMON_CD
                                             WHERE T1.AUTH_INFO ="' . $authId . '"'
                                           );

                    $data = $dba->getFetchArray($result);

                    $bumon = $data['BUMON_NAME'];
                    $name = $data['NAME'];
                    $printCnt = 1;

                    $dba->close();
                } catch (Exception $e) { 
                  echo $e->getMessage();
                }
            }
        }
    }
?>
<!DOCTYPE html>
<head>
 <meta http-equiv="content-type" content="text/html;charset=utf-8">
 <title>ストレスチェック受診システム</title>
 <link type="text/css" href="https://ajax.googleapis.com/ajax/libs/jqueryui/1/themes/redmond/jquery-ui.css" rel="stylesheet" />
 <link rel="stylesheet" type="text/css" href="css/scheck_base.css">
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1/jquery.min.js"></script>
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1/jquery-ui.min.js"></script>
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1/i18n/jquery.ui.datepicker-ja.min.js"></script>
 <script type="text/javascript">
 <!--
  jQuery( function() {
     jQuery( '#calender' ) . datepicker( {
         showOn: "button",
         buttonImage: "js/calendar.png",
         buttonImageOnly: true
     } );
  } );

  function fnPrint()
  {
    returnValue = 0;
    var obj = document.result_print;

    if (window.confirm("<?php echo $dispMsg['CFM_PRINT']; ?>"))
    {
      obj.edit_mode.value = "1";
<?php
    if (strlen($authId) > 0)
    {
        //echo 'obj.go_back.value = "0";';
    }
    else
    {
        echo 'obj.go_back.value = "1";';
    }
?>
      obj.method = "post";
      obj.action = "result_print.php";
      obj.submit();
    }
  }

<?php
    if (strlen($authId) > 0)
    {
        echo 'function fnCancel()';
        echo '{';
        echo '    returnValue = 0;';
        echo '    close();';
        echo '}';
    }
    else
    {
        echo 'function fnBack()';
        echo '{';
        echo '    var obj = document.result_print;';
        echo '    obj.method = "post";';
        echo '    obj.action = "result_print_company.php";';
        echo '    obj.submit();';
        echo '}';
    }
?>

<?php
    if (strlen($errStr) > 0)
    {
        echo 'alert("' . $errStr . '");';
        echo 'window.open(\'' . 'about:blank' . '\',\'' . '_self\'' . ').close();';
    }

    if (strlen($editMode) > 0)
    {
        $busyoCdList = "";
        if (strlen($busyoCdS) > 0 && strlen($busyoCdE) > 0)
        {
            $busyoCdList = $busyoCdS . ',' . $busyoCdE;
        }

        if (strlen($authId) > 0)
        {
            $_SESSION["RESULT_PRINT"] = "print go";
        }

        $printStress = "";
        echo 'window.open("pdf_create_result.php?auth_id=' . rawurlencode($authId) . '&print_person=' . $printMode[0] . '&print_consent=' . $printMode[1] . '&print_examination=' . $printMode[2] . '&print_company=' . $printMode[3] . '&print_group=' . $printMode[4] . '&company_cd=&busyo_cd=' . $busyoCdList . '&exa_date_s=' . $eDateS . '&exa_date_e=' . $eDateE . '&print_sts=' . $printSts . $printStress . '", "", "dialogWidth=800px; dialogHeight=480px");';
        echo 'returnValue = 1;';
        echo 'window.opener.document.result_list.submit();';
        if (strlen($authId) > 0)
        {
            echo 'window.close();';
        }
    }
?>
 // -->
 </script>
</head>
<base target="_self">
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
   <td class="ta-s" nowrap>&nbsp;<b><span size="-1">受診結果出力</span></b>
   </td>
  </tr>
 </table>
 <hr>
 <form name="result_print" method="post" onsubmit="return false;">
  <table id="main" class="m-0" width="60%">
   <tr>
    <td nowrap></td>
    <td nowrap>
<?php
    if (strlen($authId) == 0)
    {
        echo '<font color="red">※結果通知の同意がある受診者のみ印字します。</font>';
    }
?>
    </td>
   </tr>
<?php
    if (strlen($authId) > 0)
    {
        echo '<tr>';
        echo ' <td width="120" class="ta-e" nowrap>部署名：</td>';
        echo ' <td nowrap>';
        echo '  <input type="text" size="50" value="' . $bumon . '" readonly>';
        echo ' </td>';
        echo '</tr>';
        echo '<tr>';
        echo ' <td width="120" class="ta-e" nowrap>' . $dispMsg['COL_NM'] . '：</td>';
        echo ' <td nowrap><input type="text" size="50" value="' . $name . '" readonly></td>';
        echo '</tr>';
    }
    else
    {
        echo '<tr>';
        echo ' <td width="120" class="ta-e" nowrap>部署範囲：</td>';
        echo ' <td nowrap>';

        try {
            $dba = new DbAccessor();
            $dba->initialize();

            $result = $dba->getData('SELECT BUMON_NAME
                                     FROM M_BUMON
                                     WHERE COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                       AND BUMON_CD = "' . $busyoCdS . '"'
                                   );

            $data = $dba->getFetchArray($result);
            $busyoNameS = $data['BUMON_NAME'];

            $result = $dba->getData('SELECT BUMON_NAME
                                     FROM M_BUMON
                                     WHERE COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                       AND BUMON_CD = "' . $busyoCdE . '"'
                                   );

            $data = $dba->getFetchArray($result);
            $busyoNameE = $data['BUMON_NAME'];

            $dba->close();
        } catch (Exception $e) { 
          echo $e->getMessage();
        }

        if (strlen($busyoCdS) > 0)
        {
            echo '  <input type="text" name="" size="50" value="' . $busyoCdS . ':' . $busyoNameS . '" readonly>';
        }
        else
        {
            echo '  <input type="text" name="" size="50" value="" disabled>';
        }
        echo ' </td>';
        echo '</tr>';
        echo '<tr>';
        echo ' <td></td>';
        echo ' <td class="ta-s">';
        echo '～';
        echo ' </td>';
        echo '</tr>';
        echo '<tr>';
        echo ' <td></td>';
        echo ' <td nowrap>';
        if (strlen($busyoCdE) > 0)
        {
            echo '  <input type="text" name="" size="50" value="' . $busyoCdE . ':' . $busyoNameE . '" readonly>';
        }
        else
        {
            echo '  <input type="text" name="" size="50" value="" disabled>';
        }
        echo ' </td>';
        echo '</tr>';
    }
?>
   <tr>
    <td width="120" class="ta-e" nowrap>出力対象者数：</td>
    <td nowrap>
     <input type="text" value="<?php echo $printCnt ?>" size="2" readonly>件
    </td>
   </tr>
  </table>
  <br>
  <table id="main" class="m-0" width="40%">
   <tr>
    <td nowrap>
<?php
    $disabled = 'id="nodisButton"';
    if ($printCnt == 0)
    {
        $disabled = 'id="disButton" disabled';
    }
?>
     <input type="button" <?php echo $disabled; ?> onclick="fnPrint();" value="<?php echo $dispMsg['BTN_PRINT']; ?>">
    </td>
    <td nowrap>
<?php
    if (strlen($goBack) == 0)
    {
        echo '<input type="button" id="nodisButton" onclick="fnCancel();" value="キャンセル">';
    }
    else
    {
        echo '<input type="button" id="nodisButton" onclick="fnBack();" value="戻る">';
    }
?>
    </td>
   </tr>
  </table>
  <br>
  <div class="ta-c">
    <div id="footerFixed">
        <?php echo $gblMsg['COPYRIGHT']; ?>
    </div>
  </div>
  <input type="hidden" name="edit_mode" value="">
  <input type="hidden" name="auth_id" value="<?php echo $authId; ?>">
  <input type="hidden" name="busyo_cd_s" value="<?php echo $busyoCdS; ?>">
  <input type="hidden" name="busyo_cd_e" value="<?php echo $busyoCdE; ?>">
  <input type="hidden" name="print_sts" value="<?php echo $printSts; ?>">
  <input type="hidden" name="busyo_cd" value="<?php echo $busyoCd; ?>">
  <input type="hidden" name="busyo_nm_sort" value="<?php echo $busyoNmSort; ?>">
  <input type="hidden" name="txt_page_no" value="<?php echo $pageNo; ?>">
  <input type="hidden" name="go_back" value="">
<?php
  if (strlen($authId) > 0)
  {
      echo '<input type="hidden" name="chk_print_company" value="1">';
  }
?>
 </form>
 <script type="text/javascript">
 <!--
<?php
    if (strlen($editMode) == 0 && strlen($goBack) > 0)
    {
        if ($printCnt > 1000)
        {
            echo 'alert("出力件数が1000件を超えています。\r\n部署の範囲指定を見直してください。");';
            echo 'fnBack();';
        }
    }
?>
 // -->
 </script>
</body>
</html>
