<?php

    extract($_REQUEST);

    include_once('cls/DbAccessor.php');
    include_once('cls/MessageInfo.php');
    include_once('cls/FunctionCheck.php');
    include_once('cls/Parameter.php');
    include_once('cls/ProcNendo.php');
    include_once('cls/CheckInfoPdfCreator2.php');

    $ins = MessageInfo::getInstance();
    $ins->init();
    $gblMsg = $ins->getSectionValue('global_message');
    $errMsg = $ins->getSectionValue('error_message');
    $pageName = $ins->getSectionValue('page_name');
    $dispMsg = $ins->getSectionValue('examin_print');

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
            $delFlg = $pamObj->getParameter('del_flg');
            $editMode = $pamObj->getParameter('edit_mode');
            $goBack = $pamObj->getParameter('go_back');
            $pageNo = $pamObj->getParameter('txt_page_no');
            $busyoNmSort = $pamObj->getParameter('busyo_nm_sort');
            $printSts = $pamObj->getParameter('print_sts');
            $zipFile = $pamObj->getParameter('chk_zipfile');
            $printFormat = "0";
            $noExamine = "0";
            $compnayName = "";

            $nendo = $procNendo;
            $printCnt = 0;

            try {
                $dba = new DbAccessor();
                $dba->initialize();

                $whereStr = ' WHERE EXAMINEE_NENDO = ' . $nendo;
                $whereStr .= ' AND COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"';
                $whereStr .= ' AND IS_EXAMINE_PAPER = 2';
                $whereStr .= ' AND EXAMINEE_DEL_FLG = 0';

                if (strlen($busyoCdS) > 0 && strlen($busyoCdE) > 0)
                {
                    if ($busyoCdS > $busyoCdE)
                    {
                        $whereStr .= ' AND BUMON_CD BETWEEN "' . $busyoCdE . '" AND "' . $busyoCdS . '"';
                    }
                    else
                    {
                        $whereStr .= ' AND BUMON_CD BETWEEN "' . $busyoCdS . '" AND "' . $busyoCdE . '"';
                    }
                }
                if (strlen($printSts) > 0)
                {
                    if ($printSts == "1")
                    {
                        $whereStr .= ' AND EXAMINEE_PRINT_FLG = 0';
                    }
                    else if ($printSts == "2")
                    {
                        $whereStr .= ' AND EXAMINEE_PRINT_FLG = 1';
                    }
                }

                $result = $dba->getData('SELECT COUNT(*)
                                         FROM EXAMINEE_INFO'
                                         . $whereStr);

                $data = $dba->getFetchArray($result);
                $printCnt = $data[0];

                $result = $dba->getData('SELECT T1.COMPANY_CD,
                                                T1.PRINT_TYPE,
                                                T1.PRINT_NO_EXMAINE,
                                                T2.COMPANY_NAME
                                         FROM AUTH_INFO_J T1 INNER JOIN M_COMPANY T2 ON T1.COMPANY_CD = T2.COMPANY_CD
                                         WHERE T1.AUTH_NENDO = ' . $nendo . ' AND T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"');

                $data = $dba->getFetchArray($result);
                $printFormat = $data['PRINT_TYPE'];
                $noExamine = $data['PRINT_NO_EXMAINE'];
                $compnayName = $data['COMPANY_NAME'];
                $companyCd = $data['COMPANY_CD'];

                $dba->close();
            } catch (Exception $e) { 
              echo $e->getMessage();
            }

            if (strlen($editMode) > 0 && $editMode == 2)
            {
                $printTarget[0] = 1;
                $printTarget[1] = 0;

                $companyCd = $_SESSION["PHP_AUTH_USER"];

                $busyoCdList = "";
                if (strlen($busyoCdS) > 0 && strlen($busyoCdE) > 0)
                {
                    $busyoCdList = $busyoCdS . ',' . $busyoCdE;
                }
                $busyoCdList = explode(",", $busyoCdList);

                $delFlg = '0';
                $examinePaper = '3';
                $printSts = '0';
                $printFormat = 0;
                $noExamine = '1';

                $pdf = new CheckInfoPdfCreator2();
                $pdf->pdf_create_busyo($printTarget, $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $printFormat, $procNendo, $noExamine);
            }
        }
    }
?>
<!DOCTYPE html lang="ja">
<head>
 <meta http-equiv="content-type" content="text/html;charset=utf-8">
 <title><?php echo $gblMsg['TITLE']; ?></title>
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
         buttonImageOnly: true,
         changeMonth: true,
         changeYear: true
     } );
  } );
  jQuery( function() {
     jQuery( '#calender2' ) . datepicker( {
         showOn: "button",
         buttonImage: "js/calendar.png",
         buttonImageOnly: true,
         changeMonth: true,
         changeYear: true
     } );
  } );

  function fnPrint()
  {
    returnValue = 0;
    var obj = document.examinee_print;

    if ("<?php echo $printCnt ?>" == "0")
    {
        alert("出力対象がありません。\r\n出力対象条件を変更してください。");
        return;
    }

    if (window.confirm("<?php echo $dispMsg['CFM_PRINT']; ?>"))
    {
      var obj = document.examinee_print;

      obj.edit_mode.value = "1";
<?php
    if (strlen($authId) == 0)
    {
      echo 'if (obj.chk_zipfile.checked)';
      echo '{';
      echo '    obj.edit_mode.value = "2";';
      echo '}';

      echo 'obj.go_back.value = "1";';
    }
?>
      obj.method = "post";
      obj.action = "examinee_print.php";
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
        echo '    window.opener.document.examinee_list.submit();';
        echo '    var obj = document.examinee_print;';
        echo '    obj.method = "post";';
        echo '    obj.action = "examinee_print_company.php";';
        echo '    obj.submit();';
        echo '}';
    }
?>

  function fnCheckDate(datestr)
  {
    var dateSpl = datestr.split("/");

    if (dateSpl.length != 3)
    {
        return false;
    }

    try
    {
        var vYear = Number(dateSpl[0]);
        var vMonth = Number(dateSpl[1]) - 1;
        var vDay = Number(dateSpl[2]);
    }
    catch (e)
    {
      return false;
    }

    if (vMonth >= 0 && vMonth <= 11 && vDay >= 1 && vDay <= 31)
    {
       var vDt = new Date(vYear, vMonth, vDay);

       if (isNaN(vDt))
       {
         return false;
       }
       else if (vDt.getFullYear() == vYear && vDt.getMonth() == vMonth && vDt.getDate() == vDay)
       {
         return true;
       }
       else
       {
         return false;
       }
    }else{
      return false;
    }
  }

  function chekcNendo(startDate, endDate)
  {
    var sDateSpl = startDate.split("/");
    var eDateSpl = endDate.split("/");

    sNendo = getNendo(Number(sDateSpl[0]), Number(sDateSpl[1]));
    eNendo = getNendo(Number(eDateSpl[0]), Number(eDateSpl[1]));

    if (sNendo == eNendo)
    {
      return true;
    }
    else
    {
      return false;
    }
  }

  function getNendo(year, month)
  {
    if ((month >= 4) && (month <= 12))
    {
      return year;
    }
    else
    {
      return year - 1;
    }
  }

<?php
    if (strlen($errStr) > 0)
    {
        echo 'alert("' . $errStr . '");';
        echo 'window.open(\'' . 'about:blank' . '\',\'' . '_self\'' . ').close();';
    }

    if (strlen($editMode) > 0 && $editMode == 1)
    {
        $busyoCdList = "";
        if (strlen($busyoCdS) > 0 && strlen($busyoCdE) > 0)
        {
            $busyoCdList = $busyoCdS . ',' . $busyoCdE;
        }

        echo 'window.open("pdf_create.php?auth_id=' . rawurlencode($authId) . '&print_info=1&print_check=0&company_cd=&busyo_cd=' . $busyoCdList . '&del_flg=0&examinePaper=3&print_sts=' . $printSts . '&print_format=' . $printFormat . '&no_examine=' . $noExamine. '", "", "dialogWidth=800px; dialogHeight=480px");';
        echo 'returnValue = 1;';
        echo 'window.opener.document.examinee_list.submit();';
        if (strlen($authId) > 0)
        {
            echo 'window.close();';
        }
        else
        {
            echo 'window.close();';
        }
    }
    if (strlen($editMode) > 0 && $editMode == 2)
    {
        echo 'returnValue = 1;';
        echo 'window.opener.document.examinee_list.submit();';
    }
?>

 // -->
 </script>
 <base target="_self">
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
   <td class="ta-s" nowrap>&nbsp;<b><span size="-1">受診案内文出力</span></b>
   </td>
  </tr>
 </table>
 <hr>
 <form name="examinee_print" method="post"onsubmit="return false;">
<IFRAME type="hidden" src="" style="display: none" name="navframe"></IFRAME>
  <table id="main" class="m-0" width="60%">
<?php

    if (strlen($authId) > 0)
    {
        $printCnt = 1;

        try { 
            $dba = new DbAccessor();
            $dba->initialize();

            $result = $dba->getData('SELECT T1.NAME,
                                            T2.BUMON_NAME
                                     FROM EXAMINEE_INFO T1
                                            INNER JOIN M_BUMON T2 ON T1.COMPANY_CD = T2.COMPANY_CD AND T1.BUMON_CD = T2.BUMON_CD
                                     WHERE T1.AUTH_INFO ="' . $authId . '"');

            $data = $dba->getFetchArray($result);

            $bumon = $data['BUMON_NAME'];
            $name = $data['NAME'];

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

            $dba->close();
        } catch (Exception $e) { 
          echo $e->getMessage();
        }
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
    echo '<tr>';
    echo ' <td width="120" class="ta-e" nowrap>出力対象件数：</td>';
    echo ' <td nowrap>';
    echo '  <input type="text" value="' . $printCnt . '" size="2" readonly>件';
    echo ' </td>';
    echo '</tr>';

    $checked = "";
    if (strlen($zipFile) > 0 || $zipFile == "1")
    {
        $checked = " checked";
    }

    if (strlen($authId) == 0)
    {
        echo '<tr>';
        echo ' <td width="120" class="ta-e" nowrap>';
        echo '  <input type="checkbox" name="chk_zipfile" value="1"' . $checked . '>';
        echo ' </td>';
        echo ' <td nowrap>受診者毎のファイルで出力する</td>';
        echo '</tr>';
    }
?>
  </table>
  <br>
<?php
     echo '<table id="main" class="m-0" width="40%">';
?>
   <tr>
    <td nowrap>
<?php
    $disabled = 'id="nodisButton"';
    if ($printCnt == 0)
    {
        $disabled = 'id="disButton" disabled';
    }
?>
     <input type="button" <?php echo $disabled; ?> onclick="fnPrint();" value="出力">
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
  <input type="hidden" name="del_flg" value="<?php echo $delFlg; ?>">
  <input type="hidden" name="busyo_nm_sort" value="<?php echo $busyoNmSort; ?>">
  <input type="hidden" name="txt_page_no" value="<?php echo $pageNo; ?>">
  <input type="hidden" name="go_back" value="">
 </form>
 <script type="text/javascript">
 <!--
<?php
    if (strlen($editMode) == 0 && strlen($goBack) > 0)
    {
        if ($printWebCnt > 1000)
        {
            echo 'alert("Web受診の出力件数が1000件を超過しています。\r\nWeb受診を出力する場合は部署の範囲指定を見直してください。");';
            echo 'fnBack()';
        }
        else if ($printPaperCnt > 1000)
        {
            echo 'alert("問診票(紙)の出力件数が1000件を超過しています。\r\n問診票(紙)を出力する場合は部署の範囲指定を見直してください。");';
            echo 'fnBack()';
        }
        else if (($printWebCnt + $printPaperCnt) > 1000)
        {
            echo 'alert("Web受診と問診票(紙)の出力件数合計が1000件を超過しています。\r\nWeb受診と問診票(紙)を同時に出力する場合は部署の範囲指定を見直してください。");';
            echo 'fnBack()';
        }
    }
?>
 // -->
 </script>
</body>
</html>
