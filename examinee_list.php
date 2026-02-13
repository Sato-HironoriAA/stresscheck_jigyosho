<?php

    extract($_REQUEST);

    include_once('cls/DbAccessor.php');
    include_once('cls/MessageInfo.php');
    include_once('cls/FunctionCheck.php');
    include_once('cls/Parameter.php');
    include_once('cls/DbPaging.php');
    include_once('cls/ProcNendo.php');

    $ins = MessageInfo::getInstance();
    $ins->init();
    $gblMsg = $ins->getSectionValue('global_message');
    $errMsg = $ins->getSectionValue('error_message');
    $dispMsg = $ins->getSectionValue('examinee_list');

    $ins = IniFile::getInstance();
    $ins->init();
    $printMode = $ins->getValue('printmode', 'MODE');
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
            // パラメータ取得
            $pamObj = new Parameter($_GET, $_POST);
            $editMode = $pamObj->getParameter('edit_mode');
            $analyzeDisp = $pamObj->getParameter('chk_analyze_disp');
            $busyoCd = $pamObj->getParameter('busyo_cd');
            $busyoNm = $pamObj->getParameter('busyo_nm');
            $analyzeNm = $pamObj->getParameter('analyze_nm');
            $name = $pamObj->getParameter('name');
            $kname = $pamObj->getParameter('kname');
            $sex = $pamObj->getParameter('sex');
            $bymd = $pamObj->getParameter('bymd');
            $status = $pamObj->getParameter('status');
            $examine = $pamObj->getParameter('examine');

            $busyoPtn = $pamObj->getParameter('busyo_ptn');
            $analyzePtn = $pamObj->getParameter('analyze_ptn');
            $namePtn = $pamObj->getParameter('name_ptn');
            $knamePtn = $pamObj->getParameter('kname_ptn');
            $pageNo = $pamObj->getParameter('txt_page_no');
            $busyoSort = $pamObj->getParameter('busyo_sort');
            $analyzeSort = $pamObj->getParameter('analyze_sort');
            $analyzeSort2 = $pamObj->getParameter('analyze_sort2');
            $analyzeSort3 = $pamObj->getParameter('analyze_sort3');
            $analyzeSort4 = $pamObj->getParameter('analyze_sort4');
            $analyzeSort5 = $pamObj->getParameter('analyze_sort5');
            $exaEndDateSort = $pamObj->getParameter('exa_end_date_sort');
            $exaPrintSort = $pamObj->getParameter('exa_print_sort');
            $exaStatusSort = $pamObj->getParameter('exa_status_sort');
            $isExaSort = $pamObj->getParameter('is_exa_sort');
            $nameSort = $pamObj->getParameter('name_sort');
            $knameSort = $pamObj->getParameter('kname_sort');
            $sexSort = $pamObj->getParameter('sex_sort');
            $bymdSort = $pamObj->getParameter('bymd_sort');

            $initMode = 0;
            if (strlen($pageNo) == 0)
            {
                $pageNo = 1;
                $initMode = 1;

                session_start();
                $analyzeDisp = $_SESSION['analyze_disp'];
                $busyoNm = $_SESSION['busyoNm'];
                $analyzeNm = $_SESSION['analyzeNm'];
                $name = $_SESSION['name'];
                $kname = $_SESSION['kname'];
                $sex = $_SESSION['sex'];
                $bymd = $_SESSION['bymd'];
                $status = $_SESSION['status'];
                $examine = $_SESSION['examine'];
                $busyoPtn = $_SESSION['busyoPtn'];
                $analyzePtn = $_SESSION['analyzePtn'];
                $namePtn = $_SESSION['namePtn'];
                $knamePtn = $_SESSION['knamePtn'];
            }
            else
            {
                session_start();
                $_SESSION['analyze_disp'] = $analyzeDisp;
                $_SESSION['busyoNm'] = $busyoNm;
                $_SESSION['analyzeNm'] = $analyzeNm;
                $_SESSION['name'] = $name;
                $_SESSION['kname'] = $kname;
                $_SESSION['sex'] = $sex;
                $_SESSION['bymd'] = $bymd;
                $_SESSION['status'] = $status;
                $_SESSION['examine'] = $examine;
                $_SESSION['busyoPtn'] = $busyoPtn;
                $_SESSION['analyzePtn'] = $analyzePtn;
                $_SESSION['namePtn'] = $namePtn;
                $_SESSION['knamePtn'] = $knamePtn;
            }

            try {
                $dba = new DbAccessor();
                $dba->initialize();

                // 当年度を取得
                $nendo = $procNendo;

                $whereStr = ' WHERE T1.EXAMINEE_NENDO = ' . $nendo;
                $whereStr .= ' AND T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"';
                $whereStr .= ' AND T1.IS_EXAMINE_PAPER = 2';
                $whereStr .= ' AND T1.EXAMINEE_DEL_FLG = 0';

                $dataCount = 0;
                if (strlen($busyoNm) > 0)
                {
                    $whereStr .= ' AND T3.BUMON_NAME LIKE "' . fnSerachPattern($busyoNm, $busyoPtn) . '"';
                }

                if (strlen($analyzeNm) > 0)
                {
                    $whereStr .= ' AND (T1.ANALYS_GROUP_CD LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '"';
                    $whereStr .= ' OR T1.ANALYS_GROUP_CD2 LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '"';
                    $whereStr .= ' OR T1.ANALYS_GROUP_CD3 LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '"';
                    $whereStr .= ' OR T1.ANALYS_GROUP_CD4 LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '"';
                    $whereStr .= ' OR T1.ANALYS_GROUP_CD5 LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '")';
                }

                if (strlen($name) > 0)
                {
                    $whereStr .= ' AND T1.NAME LIKE "' . fnSerachPattern($name, $namePtn) . '"';
                }

                if (strlen($kname) > 0)
                {
                    $whereStr .= ' AND T1.KNAME LIKE "' . fnSerachPattern($kname, $knamePtn) . '"';
                }

                if (strlen($sex) > 0)
                {
                    if ($sex == "1")
                    {
                        $whereStr .= ' AND T1.SEX = 1';
                    }
                    else if ($sex == "2")
                    {
                        $whereStr .= ' AND T1.SEX = 2';
                    }
                }

                if (strlen($bymd) > 0)
                {
                    $whereStr .= ' AND T1.BYMD = "' . date('Y/n/j', strtotime($bymd)) . '"';
                }

                if (strlen($status) > 0)
                {
                    if ($status == "1")
                    {
                        $whereStr .= ' AND T1.EXAMINATION_STATUS_CD = "0000"';
                    }
                    else if ($status == "2")
                    {
                        $whereStr .= ' AND T1.EXAMINATION_STATUS_CD = "0001"';
                    }
                    else if ($status == "3")
                    {
                        $whereStr .= ' AND T1.EXAMINATION_STATUS_CD = "0002"';
                    }
                }

                if (strlen($examine) > 0)
                {
                    if ($examine == "1")
                    {
                        $whereStr .= ' AND T1.IS_EXAMINE = 0';
                    }
                    else if ($examine == "2")
                    {
                        $whereStr .= ' AND T1.IS_EXAMINE = 1';
                    }
                }

                $result = $dba->getData('SELECT COUNT(*)
                                         FROM ((EXAMINEE_INFO T1 INNER JOIN
                                                M_COMPANY T2 ON
                                                    T1.COMPANY_CD = T2.COMPANY_CD)
                                                        INNER JOIN M_BUMON T3 ON T1.COMPANY_CD = T3.COMPANY_CD AND T1.BUMON_CD = T3.BUMON_CD)
                                                            INNER JOIN M_EXAMINATION_STATUS T4 ON T1.EXAMINATION_STATUS_CD = T4.EXAMINATION_STATUS_CD'
                                         . $whereStr
                                       );

                $data = $dba->getFetchArray($result);
                $dataCount = $data[0];

                $dba->close();
            } catch (Exception $e) { 
              echo $e->getMessage();
            }
            $pageCount = ceil($dataCount / $pageRow);

            if (strlen($editMode) > 0 && $editMode == "1")
            {
                $fileName = '受診状況一覧.csv';
                $fileName   = mb_convert_encoding($fileName, "SJIS", "UTF-8");

                header('Pragma: private');
                header('Cache-control: private, must-revalidate');
                header("Content-Disposition: attachment; filename=" . $fileName);
                header("Content-Type: application/octet-stream;"); 

                $fp = fopen('php://output','w');
                fwrite($fp, pack('C*',0xEF,0xBB,0xBF));//BOM書き込み

                try {
                    $dba = new DbAccessor();
                    $dba->initialize();

                    $arrTitle = array();
                    array_push($arrTitle, '部署名');
                    array_push($arrTitle, '氏名');
                    array_push($arrTitle, '氏名カナ');
                    array_push($arrTitle, '性別');
                    array_push($arrTitle, '生年月日');
                    array_push($arrTitle, '受診状況');
                    fputcsv($fp, $arrTitle, ',','"');

                    $sql = 'SELECT T2.BUMON_NAME,
                                   T1.NAME,
                                   T1.KNAME,
                                   T1.SEX,
                                   T1.BYMD,
                                   T3.EXAMINATION_STATUS_STR
                            FROM EXAMINEE_INFO T1 INNER JOIN M_BUMON T2 ON T1.COMPANY_CD = T2.COMPANY_CD AND T1.BUMON_CD = T2.BUMON_CD
                                    INNER JOIN M_EXAMINATION_STATUS T3 ON T1.EXAMINATION_STATUS_CD = T3.EXAMINATION_STATUS_CD
                            WHERE T1.EXAMINEE_NENDO = ' . $nendo . '
                                   AND T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                   AND T1.IS_EXAMINE_PAPER = 2
                                   AND EXAMINEE_DEL_FLG = 0';

                    $result = $dba->getData($sql);
                    while ($data = $dba->getFetchArray($result))
                    {
                        $arrData = array();
                        array_push($arrData, $data['BUMON_NAME']);
                        array_push($arrData, $data['NAME']);
                        array_push($arrData, $data['KNAME']);
                        $val = '男';
                        if ($data['SEX'] == 2)
                        {
                            $val = '女';
                        }
                        array_push($arrData, $val);
                        array_push($arrData, date('Y/n/j', strtotime($data['BYMD'])));
                        array_push($arrData, $data['EXAMINATION_STATUS_STR']);
                        fputcsv($fp, $arrData, ',','"');
                    }

                    $dba->close();
                } catch (Exception $e) { 
                  echo $e->getMessage();
                }

                fclose($fp);
                exit;
            }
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
 <link rel="stylesheet" href="./js/themes/blue/style.css" type="text/css" media="print, projection, screen" />
 <link rel="stylesheet" type="text/css" href="css/scheck_base.css">
 <script type="text/javascript">
 <!--
  function fnSearchChange()
  {
    wTop = window.screenTop + (top.window.innerHeight / 2) - (570 / 2);
    wLeft = window.screenLeft + (top.window.innerWidth / 2) - (550 / 2);

    var ret = window.open("examinee_search.php",
                           this,
                           "width=550px,height=590px," + "top=" + wTop + ",left=" + wLeft + ";"
                         );
    if (ret == 1)
    {
      fnSearch();
    }
  }

  function fnSearch()
  {
    var obj = document.examinee_list;

    obj.company_sort.value = "";
    obj.busyo_sort.value = "";
    obj.exa_status_sort.value = "";
    obj.exa_print_sort.value = "";

    fnSubmit(1);
  }

  function fnExamineeDownload()
  {
    var obj = document.examinee_list;

    if (window.confirm("受診状況一覧を出力を行います。\r\nよろしいですか？"))
    {
        obj.edit_mode.value = "1";
        obj.method = "post";
        obj.action = "examinee_list.php";
        obj.submit();
     }
  }

  function fnPrintPerson(auth_id)
  {
    var obj = document.examinee_list;

    wTop = window.screenTop + (top.window.innerHeight / 2) - (580 / 2);
    wLeft = window.screenLeft + (top.window.innerWidth / 2) - (650 / 2);

    var ret = window.open("examinee_print.php?auth_id=" + auth_id,
                          window,
                          "width=600px,height=650px," + "top=" + wTop + ",left=" + wLeft + ";"
                         );

    if (ret == 1)
    {
      fnSubmit("<?php echo $pageNo; ?>");
    }
  }

  function fnPrintCompany(companyCd)
  {
    var obj = document.examinee_list;

    var url = "examinee_print_company.php?busyo_cd_s=&busyo_cd_e=";

    if (companyCd.length > 0)
    {
        url = url + "&company_cd=" + companyCd;
    }

    wTop = window.screenTop + (top.window.innerHeight / 2) - (880 / 2);
    wLeft = window.screenLeft + (top.window.innerWidth / 2) - (840 / 2);

    var ret = window.open(url,
                          window,
                          "width=840px, height=880px," + "top=" + wTop + ",left=" + wLeft + ";"
                         );

    fnSubmit("<?php echo $pageNo; ?>");
  }

  function fnPaging(page)
  {
    fnSubmit(page);
  }

  function fnPageMove()
  {
    var obj = document.examinee_list;

    fnSubmit(obj.txt_page_no.value);
  }

  function fnBusyoSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.busyo_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.analyze_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort2(sortVal)
  {
    var obj = document.examinee_list;
    obj.analyze_sort2.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort3(sortVal)
  {
    var obj = document.examinee_list;
    obj.analyze_sort3.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort4(sortVal)
  {
    var obj = document.examinee_list;
    obj.analyze_sort4.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort5(sortVal)
  {
    var obj = document.examinee_list;
    obj.analyze_sort5.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnNameSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.name_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnKnameSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.kname_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnSexSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.sex_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnBymdSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.bymd_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnExaStatusSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.exa_status_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnExaPrintSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.exa_print_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnIsExaSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.is_exa_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnExaEndDateSort(sortVal)
  {
    var obj = document.examinee_list;
    obj.exa_end_date_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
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

  function fnSubmit(page)
  {
    var obj = document.examinee_list;

    obj.edit_mode.value = "";
    obj.txt_page_no.value = page;
    obj.method = "post";
    obj.action = "examinee_list.php";
    obj.target = "frame2";
    obj.submit();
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
<?php
    if ($initMode == 1)
    {
        echo '<body onLoad="fnSearchChange();">';
        echo '<body>';
    }
    else
    {
        echo '<body>';
    }
?>
 <form name="examinee_list" method="post" action="">
  <table id="main" class="ta-s" style="margin-left:35px;" width="1000">
   <tr height="5"></tr>
   <tr>
    <td class="ta-s" nowrap>
<?php

?>
     <input type="button" id="nodisButton" onclick="fnSearchChange();" value="検索条件変更">
     <input type="button" id="nodisButton" onclick="fnPrintCompany('');" value="受診案内文出力" <?php echo $disabledAnalyze; ?>>
     <input type="button" id="nodisButton" onclick="fnExamineeDownload();" value="受診状況一覧出力" <?php echo $disabledAnalyze; ?>>
    </td>
    <td class="ta-e" nowrap>
<?php
    echo $dispMsg['MSG_SEARCH_RESULT'] . '：' . $dataCount . $dispMsg['MSG_SEARCH_COUNT'] . '&nbsp;&nbsp;';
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

<?php
    $checked = " checked";
    if (strlen($analyzeDisp) == 0 || $analyzeDisp == "0")
    {
        $checked = "";
    }
?>

  <table class="ta-s" style="margin-left:35px;">
  <tr><td><input type="checkbox" name="chk_analyze_disp" onclick="fnPaging(<?php echo $pageNo; ?>);" value="1" <?php echo $checked; ?>>全ての分析グループ列を表示する</td></tr>
  </table>

<?php
    echo '<table id="searchlist" class="tablesorter ta-s" style="margin-left:35px;" width="1375">';
    echo '<thead>';
    echo '<tr id="tr0" class="bgcolor-3 ta-c">';
    echo '<th width="100"><span><a href="javascript:fnBusyoSort(\''. $busyoSort . '\')">' . $dispMsg['COL_BUSYO'] . '</a>' . setSortStr($busyoSort) . '</span></th>';
    echo '<th width="105"><span><a href="javascript:fnAnalyzeSort(\''. $analyzeSort . '\')">分析グループ１</a>' . setSortStr($analyzeSort) . '</span></th>';
    if ($analyzeDisp == "1")
    {
        echo '<th width="105"><span><a href="javascript:fnAnalyzeSort2(\''. $analyzeSort2 . '\')">分析グループ２</a>' . setSortStr($analyzeSort2) . '</span></th>';
        echo '<th width="105"><span><a href="javascript:fnAnalyzeSort3(\''. $analyzeSort3 . '\')">分析グループ３</a>' . setSortStr($analyzeSort3) . '</span></th>';
        echo '<th width="105"><span><a href="javascript:fnAnalyzeSort4(\''. $analyzeSort4 . '\')">分析グループ４</a>' . setSortStr($analyzeSort4) . '</span></th>';
        echo '<th width="105"><span><a href="javascript:fnAnalyzeSort5(\''. $analyzeSort5 . '\')">分析グループ５</a>' . setSortStr($analyzeSort5) . '</span></th>';
    }
    echo '<th width="100"><span><a href="javascript:fnNameSort(\''. $nameSort . '\')">' . $dispMsg['COL_NM'] . '</a>' . setSortStr($nameSort) . '</span></th>';
    echo '<th width="100"><span><a href="javascript:fnKnameSort(\''. $knameSort . '\')">' . $dispMsg['COL_KNM'] . '</a>' . setSortStr($knameSort) . '</span></th>';
    echo '<th width="40"><span><a href="javascript:fnSexSort(\''. $sexSort . '\')">' . $dispMsg['COL_SEX'] . '</a>' . setSortStr($sexSort) . '</span></th>';
    echo '<th width="70"><span><a href="javascript:fnBymdSort(\''. $bymdSort . '\')">' . $dispMsg['COL_BYMD'] . '</a>' . setSortStr($bymdSort) . '</span></th>';
    echo '<th width="80"><span><a href="javascript:fnIsExaSort(\''. $isExaSort . '\')">' . "受診意思" . '</a>' . setSortStr($isExaSort) . '</span></th>';
    echo '<th width="80"><span><a href="javascript:fnExaEndDateSort(\''. $exaEndDateSort . '\')">' . "受診期限日" . '</a>' . setSortStr($exaEndDateSort) . '</span></th>';
    echo '<th width="110"><span><a href="javascript:fnExaPrintSort(\''. $exaPrintSort . '\')">' . "受診案内文出力" . '</a>' . setSortStr($exaPrintSort) . '</span></th>';
    echo '<th width="70"><span><a href="javascript:fnExaStatusSort(\''. $exaStatusSort . '\')">' . $dispMsg['COL_EXAMINATION_STATUS'] . '</a>' . setSortStr($exaStatusSort) . '</span></th>';
    echo '</tr>';
    echo '</thead>';

    try { 
        $dba = new DbAccessor();
        $dba->initialize();

        $sql = 'SELECT T1.AUTH_INFO,
                       T1.PERSON_NO,
                       T1.NAME,
                       T1.KNAME,
                       T1.BYMD,
                       T1.SEX,
                       T1.COMPANY_CD,
                       T2.COMPANY_NAME,
                       T1.BUMON_CD,
                       T3.BUMON_NAME,
                       T1.URL,
                       T1.IS_EXAMINE,
                       T1.IS_EXAMINE_PAPER,
                       T1.EXAMINEE_DATE_FROM,
                       T1.EXAMINEE_DATE_TO,
                       T1.EXAMINEE_PRINT_FLG,
                       T1.EXAMINATION_STATUS_CD,
                       T4.EXAMINATION_STATUS_STR,
                       T4.FONT_COLOR,
                       T1.EXAMINEE_DEL_FLG,
                       T1.UPDATE_DATE,
                       T1.UPDATE_ID,
                       T1.ANALYS_GROUP_CD,
                       T1.ANALYS_GROUP_CD2,
                       T1.ANALYS_GROUP_CD3,
                       T1.ANALYS_GROUP_CD4,
                       T1.ANALYS_GROUP_CD5,
                       T1.NO_EXAMINEE_FLG
                FROM ((EXAMINEE_INFO T1 INNER JOIN
                       M_COMPANY T2 ON
                           T1.COMPANY_CD = T2.COMPANY_CD)
                               INNER JOIN M_BUMON T3 ON T1.COMPANY_CD = T3.COMPANY_CD AND T1.BUMON_CD = T3.BUMON_CD)
                                   INNER JOIN M_EXAMINATION_STATUS T4 ON T1.EXAMINATION_STATUS_CD = T4.EXAMINATION_STATUS_CD'
                . $whereStr;

        $orderByStr = "";
        if (strlen($busyoSort) == 0 && strlen($nameSort) == 0
                && strlen($knameSort) == 0 && strlen($sexSort) == 0
                    && strlen($bymdSort) == 0 && strlen($exaPrintSort) == 0
                        && strlen($isExaSort) == 0 && strlen($exaStatusSort) == 0
                            && strlen($analyzeSort) == 0 && strlen($analyzeSort2) == 0
                                && strlen($analyzeSort3) == 0 && strlen($analyzeSort4) == 0
                                    && strlen($analyzeSort5) == 0 && strlen($exaEndDateSort) == 0)
        {
            $orderByStr = " ORDER BY T1.COMPANY_CD, T1.BUMON_CD, T1.PERSON_NO";
        }

        if (strlen($busyoSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.BUMON_CD" . $busyoSort;
            }
            else
            {
                $orderByStr .= ",T1.BUMON_CD" . $busyoSort;
            }
        }
        if (strlen($analyzeSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.ANALYS_GROUP_CD" . $analyzeSort;
            }
            else
            {
                $orderByStr .= ",T1.ANALYS_GROUP_CD" . $analyzeSort;
            }
        }
        if (strlen($analyzeSort2) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.ANALYS_GROUP_CD2" . $analyzeSort2;
            }
            else
            {
                $orderByStr .= ",T1.ANALYS_GROUP_CD2" . $analyzeSort2;
            }
        }
        if (strlen($analyzeSort3) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.ANALYS_GROUP_CD3" . $analyzeSort3;
            }
            else
            {
                $orderByStr .= ",T1.ANALYS_GROUP_CD3" . $analyzeSort3;
            }
        }
        if (strlen($analyzeSort4) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.ANALYS_GROUP_CD4" . $analyzeSort4;
            }
            else
            {
                $orderByStr .= ",T1.ANALYS_GROUP_CD4" . $analyzeSort4;
            }
        }
        if (strlen($analyzeSort5) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.ANALYS_GROUP_CD5" . $analyzeSort5;
            }
            else
            {
                $orderByStr .= ",T1.ANALYS_GROUP_CD5" . $analyzeSort5;
            }
        }
        if (strlen($nameSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.NAME" . $nameSort;
            }
            else
            {
                $orderByStr .= ",T1.NAME" . $nameSort;
            }
        }
        if (strlen($knameSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.KNAME" . $knameSort;
            }
            else
            {
                $orderByStr .= ",T1.KNAME" . $knameSort;
            }
        }
        if (strlen($sexSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.SEX" . $sexSort;
            }
            else
            {
                $orderByStr .= ",T1.SEX" . $sexSort;
            }
        }
        if (strlen($bymdSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.BYMD" . $bymdSort;
            }
            else
            {
                $orderByStr .= ",T1.BYMD" . $bymdSort;
            }
        }
        if (strlen($exaPrintSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr .= " ORDER BY T1.EXAMINEE_PRINT_FLG" . $exaPrintSort;
            }
            else
            {
                $orderByStr .= ",T1.EXAMINEE_PRINT_FLG" . $exaPrintSort;
            }
        }
        if (strlen($isExaSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr .= " ORDER BY T1.IS_EXAMINE" . $isExaSort;
            }
            else
            {
                $orderByStr .= ",T1.IS_EXAMINE" . $isExaSort;
            }
        }
        if (strlen($exaEndDateSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr .= " ORDER BY T1.EXAMINEE_DATE_TO" . $exaEndDateSort;
            }
            else
            {
                $orderByStr .= ",T1.EXAMINEE_DATE_TO" . $exaEndDateSort;
            }
        }
        if (strlen($exaStatusSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr .= " ORDER BY T1.EXAMINATION_STATUS_CD" . $exaStatusSort;
            }
            else
            {
                $orderByStr .= ",T1.EXAMINATION_STATUS_CD" . $exaStatusSort;
            }
        }

        $sql .= $orderByStr;

        $objDp = new DbPaging();
        $getSql = $objDp->getData($sql, $pageNo);

        $result = $dba->getData($getSql);
        $pos = 0;
        while ($data = $dba->getFetchArray($result))
        {
            if ($pos == 0)
            {
                echo '<tbody>';
            }

            echo '<tr>';
            echo '<td nowrap title="' . $data['BUMON_NAME'] . '">' . getDispValue($data['BUMON_NAME'], 16) . '</td>';
            echo '<td nowrap title="' . $data['ANALYS_GROUP_CD'] . '">' . getDispValue($data['ANALYS_GROUP_CD'], 16) . '</td>';
            if ($analyzeDisp == "1")
            {
                echo '<td nowrap title="' . $data['ANALYS_GROUP_CD2'] . '">' . getDispValue($data['ANALYS_GROUP_CD2'], 16) . '</td>';
                echo '<td nowrap title="' . $data['ANALYS_GROUP_CD3'] . '">' . getDispValue($data['ANALYS_GROUP_CD3'], 16) . '</td>';
                echo '<td nowrap title="' . $data['ANALYS_GROUP_CD4'] . '">' . getDispValue($data['ANALYS_GROUP_CD4'], 16) . '</td>';
                echo '<td nowrap title="' . $data['ANALYS_GROUP_CD5'] . '">' . getDispValue($data['ANALYS_GROUP_CD5'], 16) . '</td>';
            }
            echo '<td nowrap title="' . $data['NAME'] . '">' . getDispValue($data['NAME'], 24) . '</td>';
            echo '<td nowrap title="' . $data['KNAME'] . '">' . getDispValue($data['KNAME'], 24) . '</td>';
            $sexDisp = $dispMsg['SEL_MAN'];
            if ($data['SEX'] != 1)
            {
                $sexDisp = $dispMsg['SEL_WOMEN'];
            }
            echo '<td class="ta-c" nowrap>' . $sexDisp . '</td>';
            echo '<td class="ta-c" nowrap>' . date('Y/n/j', strtotime($data['BYMD'])) . '</td>';
            if ($data['IS_EXAMINE'] == 0)
            {
                echo '<td class="ta-c" nowrap><font color="#ff0000">しない</font></td>';
            }
            else
            {
                echo '<td class="ta-c" nowrap></td>';
            }
            if (!isset($data['EXAMINEE_DATE_TO']))
            {
                echo '<td class="ta-c" nowrap></td>';
            }
            else if (strtotime(date('Y-m-d')) > strtotime($data['EXAMINEE_DATE_TO']))
            {
                echo '<td class="ta-c" nowrap><font color="red">' . date('Y/n/j', strtotime($data['EXAMINEE_DATE_TO'])) . '</font></td>';
            }
            else
            {
                echo '<td class="ta-c" nowrap>' . date('Y/n/j', strtotime($data['EXAMINEE_DATE_TO'])) . '</td>';
            }
            $printStr = $dispMsg['MSG_PRINT_NONE'];
            if ($data['EXAMINEE_PRINT_FLG'] == 1)
            {
                $printStr = $dispMsg['MSG_PRINT_FINISHED'];
            }
            echo '<td class="ta-c" nowrap><a href="javascript:void(0)" onclick="fnPrintPerson(\'' . rawurlencode($data['AUTH_INFO']) . '\')">' . $printStr . '</a></td>';
            echo '<td class="ta-c" nowrap><font color="' . $data['FONT_COLOR'] . '">' .$data['EXAMINATION_STATUS_STR'] . '</font></td>';
            echo '</tr>';

            $pos++;
            if ($pos == $pageRow)
            {
                echo '</tbody>';
                echo '</table>';
            }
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
  <br>
  <div class="ta-c">
    <div id="footer">
        <?php echo $gblMsg['COPYRIGHT']; ?>
    </div>
  </div>
  <input type="hidden" name="edit_mode" value="">
  <input type="hidden" name="busyo_cd" value="<?php echo $busyoCd; ?>">
  <input type="hidden" name="busyo_nm" value="<?php echo $busyoNm; ?>">
  <input type="hidden" name="analyze_nm" value="<?php echo $analyzeNm; ?>">
  <input type="hidden" name="name" value="<?php echo $name; ?>">
  <input type="hidden" name="kname" value="<?php echo $kname; ?>">
  <input type="hidden" name="sex" value="<?php echo $sex; ?>">
  <input type="hidden" name="bymd" value="<?php echo $bymd; ?>">
  <input type="hidden" name="status" value="<?php echo $status; ?>">
  <input type="hidden" name="examine" value="<?php echo $examine; ?>">
  <input type="hidden" name="busyo_ptn" value="<?php echo $busyoPtn; ?>">
  <input type="hidden" name="analyze_ptn" value="<?php echo $analyzePtn; ?>">
  <input type="hidden" name="name_ptn" value="<?php echo $namePtn; ?>">
  <input type="hidden" name="kname_ptn" value="<?php echo $knamePtn; ?>">
  <input type="hidden" name="busyo_sort" value="<?php echo $busyoSort; ?>">
  <input type="hidden" name="analyze_sort" value="<?php echo $analyzeSort; ?>">
  <input type="hidden" name="analyze_sort2" value="<?php echo $analyzeSort2; ?>">
  <input type="hidden" name="analyze_sort3" value="<?php echo $analyzeSort3; ?>">
  <input type="hidden" name="analyze_sort4" value="<?php echo $analyzeSort4; ?>">
  <input type="hidden" name="analyze_sort5" value="<?php echo $analyzeSort5; ?>">
  <input type="hidden" name="name_sort" value="<?php echo $nameSort; ?>">
  <input type="hidden" name="kname_sort" value="<?php echo $knameSort; ?>">
  <input type="hidden" name="sex_sort" value="<?php echo $sexSort; ?>">
  <input type="hidden" name="bymd_sort" value="<?php echo $bymdSort; ?>">
  <input type="hidden" name="exa_print_sort" value="<?php echo $exaPrintSort; ?>">
  <input type="hidden" name="exa_status_sort" value="<?php echo $exaStatusSort; ?>">
  <input type="hidden" name="is_exa_sort" value="<?php echo $isExaSort; ?>">
  <input type="hidden" name="exa_end_date_sort" value="<?php echo $exaEndDateSort; ?>">
  <input type="hidden" name="print_info" value="">
  <input type="hidden" name="print_check" value="">

  <script type="text/javascript">
  <!--
<?php
    if ($initMode == 0 && $dataCount == 0)
    {
        echo 'alert("対象者はいません。");';
        echo 'fnSearchChange();';
    }
?>
  // -->
  </script>
 </form>
</body>
</html>
