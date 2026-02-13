<?php

    extract($_REQUEST);

    include_once('cls/DbAccessor.php');
    include_once('cls/MessageInfo.php');
    include_once('cls/FunctionCheck.php');
    include_once('cls/Company.php');
    include_once('cls/IniFile.php');
    include_once('cls/Parameter.php');
    include_once('cls/DbPaging.php');
    include_once('cls/ProcNendo.php');

    $ins = MessageInfo::getInstance();
    $ins->init();
    $gblMsg = $ins->getSectionValue('global_message');
    $errMsg = $ins->getSectionValue('error_message');
    $pageName = $ins->getSectionValue('page_name');
    $dispMsg = $ins->getSectionValue('result_print');

    $ins = IniFile::getInstance();
    $ins->init();
    $pageRow = $ins->getValue('pageinfo', 'PAGECOUNT');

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
            $pamObj = new Parameter($_GET, $_POST);
            $companyNm = rawurldecode($pamObj->getParameter('company_nm'));
            $busyoCdS = $pamObj->getParameter('busyo_cd_s');
            $busyoCdE = $pamObj->getParameter('busyo_cd_e');
            $pageNo = $pamObj->getParameter('txt_page_no');
            $busyoNmSort = $pamObj->getParameter('busyo_nm_sort');
            $printSts = $pamObj->getParameter('print_sts');

            $initMode = 0;
            if (strlen($pageNo) == 0)
            {
                $pageNo = 1;
                $initMode = 1;

                $companyNm = $_SESSION['rst_p_companyNm'];
                $busyoCdS = $_SESSION['rst_p_busyo_cd_s'];
                $busyoCdE = $_SESSION['rst_p_busyo_cd_e'];
                $printSts = $_SESSION['rst_p_print_sts'];
            }
            else
            {
                $_SESSION['rst_p_companyNm'] = $companyNm;
                $_SESSION['rst_p_busyo_cd_s'] = $busyoCdS;
                $_SESSION['rst_p_busyo_cd_e'] = $busyoCdE;
                $_SESSION['rst_p_print_sts'] = $printSts;
            }

            try {
                $dba = new DbAccessor();
                $dba->initialize();

                // 当年度を取得
                $nendo = $procNendo;

                // 受診しない非表示フラグ取得
                $result = $dba->getData('SELECT RESULT_CONSENT_FLG
                                         FROM  AUTH_INFO_J
                                         WHERE AUTH_NENDO = ' . $nendo . '
                                             AND COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"'
                                         );

                $data = $dba->getFetchArray($result);
                $resultConsentFlg = $data['RESULT_CONSENT_FLG'];

                $whereStr = ' WHERE T1.EXAMINEE_NENDO = ' . $nendo;
                $whereStr .= ' AND T1.EXAMINEE_DEL_FLG = 0';
                $whereStr .= ' AND T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"';
                $whereStr .= ' AND T1.IS_EXAMINE = 1';
                $whereStr .= ' AND T1.EXAMINATION_STATUS_CD = "0002"';
                $whereStr .= ' AND T1.IS_EXAMINE_PAPER = 2';
                if ($resultConsentFlg == 1)
                {
                    $whereStr .= ' AND T2.RESULT_OK_FLG = 1';
                }

                $dataCount = 0;
                $result = $dba->getData('SELECT COUNT(*)
                                         FROM EXAMINEE_INFO T1
                                                INNER JOIN CHECK_RESULT_INFO T2 ON T1.AUTH_INFO = T2.AUTH_INFO'
                                         . $whereStr .
                                        ' GROUP BY T1.COMPANY_CD, T1.BUMON_CD'
                                       );

                $data = $dba->getFetchArray($result);
                $dataCount = $data[0];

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

            $pageCount = ceil($dataCount / $pageRow);
        }
    }

    function fnSerachPattern($str, $ptn)
    {
        $searchStr = $str;
        if ($ptn == "0")
        {
            $searchStr = $str . "%";
        }
        else if ($ptn == "1")
        {
            $searchStr = "%" . $str;
        }
        else if ($ptn == "2")
        {
            $searchStr = "%" . $str . "%";
        }
        else if ($ptn == "3")
        {
            $searchStr = $str;
        }
        
        return $searchStr;
    }
?>
<!DOCTYPE html>
<head>
 <meta http-equiv="content-type" content="text/html;charset=utf-8">
 <link type="text/css" href="https://ajax.googleapis.com/ajax/libs/jqueryui/1/themes/redmond/jquery-ui.css" rel="stylesheet" />
 <link rel="stylesheet" href="./js/themes/blue/style.css" type="text/css" media="print, projection, screen" />
 <link rel="stylesheet" type="text/css" href="css/scheck_base.css">
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1/jquery.min.js"></script>
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1/jquery-ui.min.js"></script>
 <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1/i18n/jquery.ui.datepicker-ja.min.js"></script>
 <title><?php echo $gblMsg['TITLE']; ?></title>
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

  function fnSelectInit(val)
  {
    if (val.length == 0)
    {
      return "0";
    }
    else
    {
      return val;
    }
  }

  function fnPaging(page)
  {
    fnSubmit(page);
  }

  function fnPageMove()
  {
    var obj = document.result_print_company;

    fnSubmit(obj.txt_page_no.value);
  }

  function fnBusyoNmSort(sortVal)
  {
    var obj = document.result_print_company;
    obj.busyo_nm_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnSearch()
  {
    var obj = document.result_print_company;

    obj.txt_page_no.value = 1;
    obj.busyo_cd_s.value = "";
    obj.busyo_cd_e.value = "";

    obj.method = "post";
    obj.action = "result_print_company.php";
    obj.submit();
  }

  function fnSubmit(page)
  {
    var obj = document.result_print_company;

    obj.txt_page_no.value = page;

    obj.busyo_cd_s.value = obj.sel_busyo_s.value;
    obj.busyo_cd_e.value = obj.sel_busyo_e.value;

    obj.method = "post";
    obj.action = "result_print_company.php";
    obj.submit();
  }

  function fnSortVal(sortVal)
  {
    retVal = "";
    if (sortVal == "")
    {
      retVal = " ASC";
    }
    else if (sortVal == " ASC")
    {
      retVal = " DESC";
    }

    return retVal;
  }

  function fnNext()
  {
      var obj = document.result_print_company;

      obj.busyo_cd_s.value = obj.sel_busyo_s.value;
      obj.busyo_cd_e.value = obj.sel_busyo_e.value;
      obj.print_sts.value = obj.sel_print.value;

      obj.method = "post";
      obj.action = "result_print.php";
      obj.submit();
  }

  function fnCancel()
  {
    close();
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
 <base target="_self">
</head>
<body>
 <!--<form name="result_print_company" method="post" onsubmit="return false;">-->
 <form name="result_print_company" method="post" action="">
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
    <td class="ta-s" nowrap>&nbsp;<b><span size="-1">受診結果出力（部署選択）</span></b>
    </td>
   </tr>
  </table>
  <table id="main" class="m-0" width="90%">
   <tr>
    <td class="ta-e" nowrap>
<?php
    echo '対象部署件数' . '：' . $dataCount . '件' . '&nbsp;&nbsp;';
?>
    </td>
    <td width="50" nowrap></td>
<?php
    if ($pageCount < 1)
    {
        $pageCount = 1;
    }
    if ($pageNo > $pageCount)
    {
        $pageNo = $pageCount;
    }
    if ($pageNo <= 0)
    {
        $pageNo = 1;
    }

    if ($pageNo == 1)
    {
        echo '<td class="ta-e" nowrap>';
        echo '<input type="button" id="disButtonS" value="<<" disabled>';
        echo '<input type="button" id="disButtonS" value="<" disabled>';
    }
    else
    {
        echo '<td class="ta-e" nowrap>';
        echo '<input type="button" id="nodisButtonS" onclick="fnPaging(1);" value="<<">';
        echo '<input type="button" id="nodisButtonS" onclick="fnPaging(' . ($pageNo - 1) . ');" value="<">';
    }

    echo '&nbsp;&nbsp;<input type="text" name="txt_page_no" maxlength="4" size="1" style="ime-mode: disabled;" value="' . $pageNo . '">&nbsp;';
    echo '&nbsp;/&nbsp;' . $pageCount . '&nbsp;';
    echo '<input type="button" id="nodisButtonM" onclick="fnPageMove();" value="移動">';

    if ($pageNo == $pageCount)
    {
        echo '<input type="button" id="disButtonS" value=">" disabled>';
        echo '<input type="button" id="disButtonS" value=">>" disabled>';
        echo '</td>';
    }
    else
    {
        echo '<input type="button" id="nodisButtonS" onclick="fnPaging(' . ($pageNo + 1) . ');" value=">">';
        echo '<input type="button" id="nodisButtonS" onclick="fnPaging(' . $pageCount . ');" value=">>">';
        echo '</td>';
    }
?>
   </tr>
  </table>
  <table id="searchlist" class="tablesorter m-0" width="80%">
  <thead>
   <tr id="tr0" class="bgcolor-3 ta-c">
    <th width="150" nowrap><span><a href="javascript:fnBusyoNmSort('<?php echo $busyoNmSort; ?>')">部署名</a><?php echo setSortStr($busyoNmSort); ?></span></th>
    <th width="100" nowrap><span>出力対象者数</span></th>
   </tr>
   </thead>
   <tbody>
<?php
    try { 
        $dba = new DbAccessor();
        $dba->initialize();

        $sql = 'SELECT T1.COMPANY_CD,
                       T2.COMPANY_NAME,
                       T1.BUMON_CD,
                       T3.BUMON_NAME
                FROM EXAMINEE_INFO T1
                       INNER JOIN M_COMPANY T2 ON T1.COMPANY_CD = T2.COMPANY_CD
                           INNER JOIN M_BUMON T3 ON T1.COMPANY_CD = T3.COMPANY_CD AND T1.BUMON_CD = T3.BUMON_CD
                               INNER JOIN CHECK_RESULT_INFO T4 ON T1.AUTH_INFO = T4.AUTH_INFO';

        $whereStr = ' WHERE T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"';
        $sql .= $whereStr . ' GROUP BY T1.COMPANY_CD, T1.BUMON_CD';

        $orderByStr = "";
        if (strlen($busyoNmSort) == 0)
        {
            $orderByStr = " ORDER BY T1.BUMON_CD";
        }

        if (strlen($busyoNmSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T3.BUMON_NAME" . $busyoNmSort;
            }
            else
            {
                $orderByStr .= ",T3.BUMON_NAME" . $busyoNmSort;
            }
        }

        $sql .= $orderByStr;

        $objDp = new DbPaging();
        $getSql = $objDp->getData($sql, $pageNo);

        $result = $dba->getData($getSql);

        while ($data = $dba->getFetchArray($result))
        {
            try {
                $dba = new DbAccessor();
                $dba->initialize();

                // 当年度を取得
                $nendo = $procNendo;

                $whereStr = ' WHERE T1.EXAMINEE_NENDO = ' . $nendo;
                $whereStr .= ' AND T1.EXAMINATION_STATUS_CD = "0002"';
                $whereStr .= ' AND T1.COMPANY_CD = "' . $data['COMPANY_CD'] . '"';
                $whereStr .= ' AND T1.BUMON_CD = "' . $data['BUMON_CD'] . '"';
                $whereStr .= ' AND T1.EXAMINEE_DEL_FLG = 0';
                $whereStr .= ' AND T1.IS_EXAMINE = 1';
                $whereStr .= ' AND T1.IS_EXAMINE_PAPER = 2';
                if ($resultConsentFlg == 1)
                {
                    $whereStr .= ' AND T2.RESULT_OK_FLG = 1';
                }

                $result2 = $dba->getData('SELECT COUNT(*)
                                          FROM EXAMINEE_INFO T1
                                            INNER JOIN CHECK_RESULT_INFO T2 ON T1.AUTH_INFO = T2.AUTH_INFO'
                                          . $whereStr);

                $data2 = $dba->getFetchArray($result2);

                $printCnt = $data2[0];

                $dba->close();
            } catch (Exception $e) { 
              echo $e->getMessage();
            }

            echo '<tr id="tr1" nowrap>';
            echo ' <td nowrap title="' . $data['BUMON_NAME'] . '">' . getDispValue($data['BUMON_NAME'], 25) . '</td>';
            echo ' <td class="ta-c" nowrap>' . $printCnt . '</td>';
            echo '</tr>';
        }

        $dba->close();
    } catch (Exception $e) { 
      echo $e->getMessage();
    }

    function setSortStr($sortVal)
    {
        $retStr = "";
        if ($sortVal == " ASC")
        {
            $retStr = "▼";
        }
        if ($sortVal == " DESC")
        {
            $retStr = "▲";
        }

        return $retStr;
    }

    function getDispValue($data, $ePos)
    {
        return mb_strimwidth($data, 0, $ePos, '***', 'utf-8');
    }
?>
   </tbody>
  </table>
  <table id="main" class="m-0" width="90%">
   <tr>
    <td class="ta-s">【部署範囲指定】</td>
   </tr>
   <tr>
    <td width="140">部署(開始)：</td>
    <td class="ta-s" colspan="3">
<?php
    try {
        $dba = new DbAccessor();
        $dba->initialize();

        $result = $dba->getData('SELECT T1.BUMON_CD,
                                        T2.BUMON_NAME
                                 FROM EXAMINEE_INFO T1
                                        INNER JOIN M_BUMON T2 ON T1.COMPANY_CD = T2.COMPANY_CD AND T1.BUMON_CD = T2.BUMON_CD
                                 WHERE T1.EXAMINEE_NENDO = ' . $nendo . ' 
                                   AND T1.EXAMINEE_DEL_FLG = 0
                                   AND T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                 GROUP BY T1.COMPANY_CD, T1.BUMON_CD
                                 ORDER BY T1.BUMON_CD');

        echo '<select name="sel_busyo_s">"';
        while ($data = $dba->getFetchArray($result))
        {
            $selected = "";
            if ($data['BUMON_CD'] == $busyoCdS)
            {
                $selected = " selected";
            }
            echo '  <option value="' . $data['BUMON_CD'] . '"' . $selected . '>' . $data['BUMON_CD'] . ':' . $data['BUMON_NAME'] . '</option>';
        }
        echo '</select>';

        $dba->close();
    } catch (Exception $e) { 
      echo $e->getMessage();
    }
?>
    </td>
   </tr>
   <tr>
    <td></td>
    <td>～</td>
   </tr>
   <tr>
    <td width="140">部署(終了)：</td>
    <td class="ta-s" colspan="3">
<?php
    try {
        $dba = new DbAccessor();
        $dba->initialize();

        $result = $dba->getData('SELECT T1.BUMON_CD,
                                        T2.BUMON_NAME
                                 FROM EXAMINEE_INFO T1
                                        INNER JOIN M_BUMON T2 ON T1.COMPANY_CD = T2.COMPANY_CD AND T1.BUMON_CD = T2.BUMON_CD
                                 WHERE T1.EXAMINEE_NENDO = ' . $nendo . ' 
                                   AND T1.EXAMINEE_DEL_FLG = 0
                                   AND T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                 GROUP BY T1.COMPANY_CD, T1.BUMON_CD
                                 ORDER BY T1.BUMON_CD');

        echo '<select name="sel_busyo_e">"';
        while ($data = $dba->getFetchArray($result))
        {
            $selected = "";
            if ($data['BUMON_CD'] == $busyoCdE)
            {
                $selected = " selected";
            }
            echo '  <option value="' . $data['BUMON_CD'] . '"' . $selected . '>' . $data['BUMON_CD'] . ':' . $data['BUMON_NAME'] . '</option>';
        }
        echo '</select>';

        $dba->close();
    } catch (Exception $e) { 
      echo $e->getMessage();
    }
?>
    </td>
   </tr>
   <tr>
    <td width="140">受診結果出力：</td>
    <td class="ta-s" colspan="3">
     <select name="sel_print">
<?php
    $selected = "";
    if ($printSts == "0")
    {
        $selected = " selected";
    }
?>
      <option value="0" <?php echo $selected; ?>></option>
<?php
    $selected = "";
    if (strlen($printSts) == 0 || $printSts == "1")
    {
        $selected = " selected";
    }
?>
      <option value="1" <?php echo $selected; ?>>未</option>
<?php
    $selected = "";
    if ($printSts == "2")
    {
        $selected = " selected";
    }
?>
      <option value="2" <?php echo $selected; ?>>済</option>
     </select>
    </td>
   </tr>
  </table>
  <br>
  <table id="main" class="m-0" width="40%">
   <tr>
    <td nowrap>
     <input type="button" id="nodisButton" name="btn_next" onclick="fnNext();" value="次へ">
    </td>
    <td nowrap>
     <input type="button" id="nodisButton" name="btn_cancel" onclick="fnCancel();" value="キャンセル">
    </td>
   </tr>
  </table>
  <br><br>
  <div class="ta-c">
    <div id="footerFixed">
        <?php echo $gblMsg['COPYRIGHT']; ?>
    </div>
  </div>
  <input type="hidden" name="busyo_cd_s" value="<?php echo $busyoCdS; ?>">
  <input type="hidden" name="busyo_cd_e" value="<?php echo $busyoCdE; ?>">
  <input type="hidden" name="print_sts" value="<?php echo $printSts; ?>">
  <input type="hidden" name="go_back" value="1">
  <input type="hidden" name="busyo_cd_sort" value="<?php echo $busyoCdSort; ?>">
  <input type="hidden" name="busyo_nm_sort" value="<?php echo $busyoNmSort; ?>">
 </form>
</body>
</html>
