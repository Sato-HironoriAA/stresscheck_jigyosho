<?php

    extract($_REQUEST);

    include_once('cls/DbAccessor.php');
    include_once('cls/MessageInfo.php');
    include_once('cls/FunctionCheck.php');
    include_once('cls/IniFile.php');
    include_once('cls/Parameter.php');
    include_once('cls/DbPaging.php');
    include_once('cls/AutoJudgeA_high.php');
    include_once('cls/AutoJudgeB_high.php');
    include_once('cls/AutoJudgeC_high.php');
    include_once('cls/ProcNendo.php');

    $ins = MessageInfo::getInstance();
    $ins->init();
    $errMsg = $ins->getSectionValue('error_message');
    $gblMsg = $ins->getSectionValue('global_message');
    $dispMsg = $ins->getSectionValue('result_list');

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
            $busyoNm = $pamObj->getParameter('busyo_nm');
            $analyzeNm = $pamObj->getParameter('analyze_nm');
            $name = $pamObj->getParameter('name');
            $kname = $pamObj->getParameter('kname');
            $sex = $pamObj->getParameter('sex');
            $bymd = $pamObj->getParameter('bymd');
            $print = $pamObj->getParameter('print');
            $concent = $pamObj->getParameter('concent');
            $interview = $pamObj->getParameter('interview');
            $eDateS = $pamObj->getParameter('examinee_end_s');
            $eDateE = $pamObj->getParameter('examinee_end_e');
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
            $nameSort = $pamObj->getParameter('name_sort');
            $knameSort = $pamObj->getParameter('kname_sort');
            $sexSort = $pamObj->getParameter('sex_sort');
            $bymdSort = $pamObj->getParameter('bymd_sort');
            $eDateSort = $pamObj->getParameter('edate_sort');
            $resultPrintSort = $pamObj->getParameter('result_print_sort');
            $resultConsentSort = $pamObj->getParameter('result_consent_sort');
            $doctorInterviewSort = $pamObj->getParameter('doctor_interview_sort');

            $initMode = 0;
            session_start();
            if (strlen($pageNo) == 0)
            {
                $pageNo = 1;
                $initMode = 1;

                $analyzeDisp = $_SESSION['rst_analyze_disp'];
                $busyoNm = $_SESSION['rst_s_busyoNm'];
                $analyzeNm = $_SESSION['rst_s_analyzeNm'];
                $name = $_SESSION['rst_s_name'];
                $kname = $_SESSION['rst_s_kname'];
                $sex = $_SESSION['rst_s_sex'];
                $bymd = $_SESSION['rst_s_bymd'];
                $eDateS = $_SESSION['rst_s_exaEndDateS'];
                $eDateE = $_SESSION['rst_s_exaEndDateE'];
                $print = $_SESSION['rst_s_print'];
                $concent = $_SESSION['rst_s_concent'];
                $interview = $_SESSION['rst_s_interview'];
                $busyoPtn = $_SESSION['rst_s_busyoPtn'];
                $analyzePtn = $_SESSION['rst_s_analyzePtn'];
                $namePtn = $_SESSION['rst_s_namePtn'];
                $knamePtn = $_SESSION['rst_s_knamePtn'];
            }
            else
            {
                $_SESSION['rst_analyze_disp'] = $analyzeDisp;
                $_SESSION['rst_s_busyoNm'] = $busyoNm;
                $_SESSION['rst_s_analyzeNm'] = $analyzeNm;
                $_SESSION['rst_s_name'] = $name;
                $_SESSION['rst_s_kname'] = $kname;
                $_SESSION['rst_s_sex'] = $sex;
                $_SESSION['rst_s_bymd'] = $bymd;
                $_SESSION['rst_s_exaEndDateS'] = $eDateS;
                $_SESSION['rst_s_exaEndDateE'] = $eDateE;
                $_SESSION['rst_s_print'] = $print;
                $_SESSION['rst_s_concent'] = $concent;
                $_SESSION['rst_s_interview'] = $interview;
                $_SESSION['rst_s_busyoPtn'] = $busyoPtn;
                $_SESSION['rst_s_analyzePtn'] = $analyzePtn;
                $_SESSION['rst_s_namePtn'] = $namePtn;
                $_SESSION['rst_s_knamePtn'] = $knamePtn;
            }

            $dataCount = 0;
            try {
                $dba = new DbAccessor();
                $dba->initialize();

                // 当年度を取得
                $nendo = $procNendo;

                $whereStr = ' WHERE T2.EXAMINATION_STATUS_CD = "0002" AND T2.EXAMINEE_DEL_FLG = 0 AND T2.IS_EXAMINE = 1 AND T2.EXAMINEE_NENDO = ' . $nendo;
                $whereStr = ' AND T2.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '" AND T2.EXAMINATION_STATUS_CD = "0002" AND T2.IS_EXAMINE_PAPER = 2';

                if (strlen($busyoNm) > 0)
                {
                    $whereStr .= ' AND T4.BUMON_NAME LIKE "' . fnSerachPattern($busyoNm, $busyoPtn) . '"';
                }

                if (strlen($analyzeNm) > 0)
                {
                    $whereStr .= ' AND (T2.ANALYS_GROUP_CD LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '"';
                    $whereStr .= ' OR T2.ANALYS_GROUP_CD2 LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '"';
                    $whereStr .= ' OR T2.ANALYS_GROUP_CD3 LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '"';
                    $whereStr .= ' OR T2.ANALYS_GROUP_CD4 LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '"';
                    $whereStr .= ' OR T2.ANALYS_GROUP_CD5 LIKE "' . fnSerachPattern($analyzeNm, $analyzePtn) . '")';
                }

                if (strlen($name) > 0)
                {
                    $whereStr .= ' AND T2.NAME LIKE "' . fnSerachPattern($name, $namePtn) . '"';
                }

                if (strlen($kname) > 0)
                {
                    $whereStr .= ' AND T2.KNAME LIKE "' . fnSerachPattern($kname, $knamePtn) . '"';
                }

                if (strlen($sex) > 0)
                {
                    if ($sex == "1")
                    {
                        $whereStr .= ' AND T2.SEX = 1';
                    }
                    else if ($sex == "2")
                    {
                        $whereStr .= ' AND T2.SEX = 2';
                    }
                }

                if (strlen($bymd) > 0)
                {
                    $whereStr .= ' AND T2.BYMD = "' . date('Y/n/j', strtotime($bymd)) . '"';
                }

                if (strlen($eDateS) > 0 && strlen($eDateE) > 0)
                {
                    $whereStr .= ' AND T1.CHECK_EDATE BETWEEN "' . date('Y/n/j H:i:s', strtotime($eDateS . "00:00:00")) . '" AND "' . date('Y/n/j H:i:s', strtotime($eDateE . "23:59:59")) . '"';
                }
                else if (strlen($eDateS) > 0)
                {
                    $whereStr .= ' AND T1.CHECK_EDATE >= "' . date('Y/n/j H:i:s', strtotime($eDateS . "00:00:00")) . '"';
                }
                else if (strlen($eDateE) > 0)
                {
                    $whereStr .= ' AND T1.CHECK_EDATE <= "' . date('Y/n/j H:i:s', strtotime($eDateE . "23:59:59")) . '"';
                }

                if (strlen($print) > 0)
                {
                    if ($print == "1")
                    {
                        $whereStr .= ' AND T1.RESULT_PRINT_FLG = 0';
                    }
                    else if ($print == "2")
                    {
                        $whereStr .= ' AND T1.RESULT_PRINT_FLG = 1';
                    }
                }

                if (strlen($concent) > 0)
                {
                    if ($concent == "1")
                    {
                        $whereStr .= ' AND T1.RESULT_OK_FLG = 0';
                    }
                    else if ($concent == "2")
                    {
                        $whereStr .= ' AND T1.RESULT_OK_FLG = 1';
                    }
                    else if ($concent == "3")
                    {
                        $whereStr .= ' AND T1.RESULT_OK_FLG = 2';
                    }
                    else if ($concent == "4")
                    {
                        $whereStr .= ' AND T1.RESULT_OK_FLG = 3';
                    }
                }

                if (strlen($interview) > 0)
                {
                    if ($interview == "1")
                    {
                        $whereStr .= ' AND T1.DOCTOR_INTERVIEW_OK_FLG = 0';
                        $whereStr .= ' AND T1.STRESS_STATE > 4';
                    }
                    else if ($interview == "2")
                    {
                        $whereStr .= ' AND T1.DOCTOR_INTERVIEW_OK_FLG = 1';
                    }
                    else if ($interview == "3")
                    {
                        $whereStr .= ' AND T1.DOCTOR_INTERVIEW_OK_FLG = 2';
                    }
                }

                $result = $dba->getData('SELECT COUNT(*)
                                         FROM ((CHECK_RESULT_INFO T1 
                                                 INNER JOIN EXAMINEE_INFO T2 ON T1.AUTH_INFO = T2.AUTH_INFO)
                                                 INNER JOIN M_COMPANY T3 ON T2.COMPANY_CD = T3.COMPANY_CD)
                                                 INNER JOIN M_BUMON T4 ON T2.COMPANY_CD = T4.COMPANY_CD AND T2.BUMON_CD = T4.BUMON_CD
                                                 INNER JOIN M_STRESS_STATUS T5 ON T1.STRESS_STATUS_CD = T5.STRESS_STATUS_CD'
                                         . $whereStr);

                $data = $dba->getFetchArray($result);

                $dataCount = $data[0];

                // 受診しない非表示フラグ取得
                $result = $dba->getData('SELECT RESULT_CONSENT_FLG,
                                                DOCTOR_INTERVIEW_FLG
                                         FROM  AUTH_INFO_J
                                         WHERE AUTH_NENDO = ' . $nendo . '
                                             AND COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"'
                                         );

                $data = $dba->getFetchArray($result);
                $resultConsentFlg = $data['RESULT_CONSENT_FLG'];
                $doctorInterviewFlg = $data['DOCTOR_INTERVIEW_FLG'];

                $dba->close();
            } catch (Exception $e) { 
              echo $e->getMessage();
            }
            $pageCount = ceil($dataCount / $pageRow);

            // ファイルダウンロード可否フラグ
            $analyzeDownloadFlg = 0; // 集団分析結果ダウンロード可否
            $resultDownloadFlg = 0; // 受診結果通知書ダウンロード可否    
            try {
                $dba = new DbAccessor();
                $dba->initialize();

                $result = $dba->getData('SELECT RESULT_DOWNLOAD_DATE,
                                                RESULT_DOWNLOAD_FLG,
                                                ANALYZE_DOWNLOAD_FLG
                                         FROM AUTH_INFO_J
                                         WHERE AUTH_ID = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                           AND AUTH_NENDO = ' . $nendo . '
                                           AND COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"'
                                       );

                $data = $dba->getFetchArray($result);
                $resultDownloadDate = $data['RESULT_DOWNLOAD_DATE'];
                $resultDownloadFlg = $data['RESULT_DOWNLOAD_FLG'];
                $analyzeDownloadFlg = $data['ANALYZE_DOWNLOAD_FLG'];

                $dba->close();
            } catch (Exception $e) { 
              echo $e->getMessage();
            }

            // 結果通知同意一覧出力
            if (strlen($editMode) > 0 && $editMode == "1")
            {
                $fileName = '結果通知同意一覧.csv';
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
                    array_push($arrTitle, '結果通知同意の有無');
                    fputcsv($fp, $arrTitle, ',','"');

                    $sql = 'SELECT T2.BUMON_NAME,
                                   T1.NAME,
                                   T1.KNAME,
                                   T1.BYMD,
                                   T3.EXAMINATION_STATUS_STR,
                                   T4.CHECK_EDATE,
                                   T4.RESULT_OK_FLG
                            FROM EXAMINEE_INFO T1 INNER JOIN M_BUMON T2 ON T1.COMPANY_CD = T2.COMPANY_CD AND T1.BUMON_CD = T2.BUMON_CD
                                    INNER JOIN M_EXAMINATION_STATUS T3 ON T1.EXAMINATION_STATUS_CD = T3.EXAMINATION_STATUS_CD
                                        INNER JOIN CHECK_RESULT_INFO T4 ON T1.AUTH_INFO = T4.AUTH_INFO
                            WHERE T1.EXAMINEE_NENDO = ' . $nendo . '
                                   AND T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                   AND T1.IS_EXAMINE_PAPER = 2
                                   AND T1.EXAMINATION_STATUS_CD = "0002"
                                   AND T1.IS_EXAMINE = 1
                                   AND T1.EXAMINEE_DEL_FLG = 0';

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
                        $val = "未設定";
                        if ($data['RESULT_OK_FLG'] == 1)
                        {
                            $val = "同意有";
                        }
                        if ($data['RESULT_OK_FLG'] == 2)
                        {
                            $val = "同意無";
                        }
                        if ($data['RESULT_OK_FLG'] == 3)
                        {
                            $val = "再";
                        }
                        array_push($arrData, $val);
                        fputcsv($fp, $arrData, ',','"');
                    }

                    $dba->close();
                } catch (Exception $e) { 
                  echo $e->getMessage();
                }

                fclose($fp);
                exit;
            }

            // 医師面談受否一覧出力
            if (strlen($editMode) > 0 && $editMode == "2")
            {
                $fileName = '医師面談受否一覧.csv';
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
                    array_push($arrTitle, '医師面談受否の有無');
                    fputcsv($fp, $arrTitle, ',','"');

                    $sql = 'SELECT T2.BUMON_NAME,
                                   T1.NAME,
                                   T1.KNAME,
                                   T1.BYMD,
                                   T3.EXAMINATION_STATUS_STR,
                                   T4.CHECK_EDATE,
                                   T4.STRESS_STATE,
                                   T4.DOCTOR_INTERVIEW_OK_FLG
                            FROM EXAMINEE_INFO T1 INNER JOIN M_BUMON T2 ON T1.COMPANY_CD = T2.COMPANY_CD AND T1.BUMON_CD = T2.BUMON_CD
                                    INNER JOIN M_EXAMINATION_STATUS T3 ON T1.EXAMINATION_STATUS_CD = T3.EXAMINATION_STATUS_CD
                                        INNER JOIN CHECK_RESULT_INFO T4 ON T1.AUTH_INFO = T4.AUTH_INFO
                            WHERE T1.EXAMINEE_NENDO = ' . $nendo . '
                                   AND T1.COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                   AND T1.IS_EXAMINE_PAPER = 2
                                   AND T1.EXAMINATION_STATUS_CD = "0002"
                                   AND T1.IS_EXAMINE = 1
                                   AND T1.EXAMINEE_DEL_FLG = 0';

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

                        $val = "対象外";
                        if ($data['DOCTOR_INTERVIEW_OK_FLG'] == 0 && isset($data['STRESS_STATE']) && intval($data['STRESS_STATE']) > 4)
                        {
                            $val = "未設定";
                        }
                        if ($data['DOCTOR_INTERVIEW_OK_FLG'] == 1)
                        {
                            $val = "同意有";
                        }
                        if ($data['DOCTOR_INTERVIEW_OK_FLG'] == 2)
                        {
                            $val = "同意無";
                        }
                        array_push($arrData, $val);
                        fputcsv($fp, $arrData, ',','"');
                    }

                    $dba->close();
                } catch (Exception $e) { 
                  echo $e->getMessage();
                }

                fclose($fp);
                exit;
            }

            // 集団分析結果出力
            if ($analyzeDownloadFlg == 1)
            {
                try {
                    $dba = new DbAccessor();
                    $dba->initialize();

                    $result = $dba->getData('SELECT ANALYZE_FILENAME,
                                                    ANALYZE_FILEPATH
                                             FROM AUTH_INFO_J
                                             WHERE AUTH_ID = "' . $_SESSION["PHP_AUTH_USER"] . '"
                                               AND AUTH_NENDO = ' . $nendo . '
                                               AND COMPANY_CD = "' . $_SESSION["PHP_AUTH_USER"] . '"'
                                           );

                    $data = $dba->getFetchArray($result);
                    $analyzeFileName = $data['ANALYZE_FILENAME'];
                    $analyzeFilePath = $data['ANALYZE_FILEPATH'];

                    $dba->close();
                } catch (Exception $e) { 
                  echo $e->getMessage();
                }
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
    wTop = window.screenTop + (top.window.innerHeight / 2) - (600 / 2);
    wLeft = window.screenLeft + (top.window.innerWidth / 2) - (600 / 2);

    var ret = window.open("result_search.php",
                          this,
                          "width=600px, height=600px," + "top=" + wTop + ",left=" + wLeft + ";"
                         );

    if (ret == 1)
    {
      fnSearch();
    }
  }

  function fnSearch()
  {
    var obj = parent.frame2.result_list;

    obj.busyo_sort.value = "";
    obj.result_print_sort.value = "";
    obj.result_consent_sort.value = "";
    obj.doctor_interview_sort.value = "";
    obj.edate_sort.value = "";

    fnSubmit(1);
  }

  function fnPrintCompany()
  {
    var obj = document.result_list;

    var url = "result_print_company.php?busyo_cd_s=&busyo_cd_e=";

    wTop = window.screenTop + (top.window.innerHeight / 2) - (880 / 2);
    wLeft = window.screenLeft + (top.window.innerWidth / 2) - (840 / 2);

    var ret = window.open(url,
                          window,
                          "width=840px, height=880px," + "top=" + wTop + ",left=" + wLeft + ";"
                         );

    fnSubmit("<?php echo $pageNo; ?>");
  }

  function fnPrintPerson(auth_id)
  {
    var obj = document.result_list;

    wTop = window.screenTop + (top.window.innerHeight / 2) - (740 / 2);
    wLeft = window.screenLeft + (top.window.innerWidth / 2) - (740 / 2);

    var ret = window.open("result_print.php?auth_id=" + auth_id,
                          window,
                          "width=740px, height=740px," + "top=" + wTop + ",left=" + wLeft + ";"
                         );

    if (ret == 1)
    {
      fnSubmit("<?php echo $pageNo; ?>");
    }
  }

  function fnConsentDownload()
  {
    var obj = document.result_list;

    if (window.confirm("結果通知同意一覧を出力を行います。\r\nよろしいですか？"))
    {
        obj.edit_mode.value = "1";
        obj.method = "post";
        obj.action = "result_list.php";
        obj.submit();
     }
  }

  function fnDoctorInterviewDownload()
  {
    var obj = document.result_list;

    if (window.confirm("医師面談受否一覧を出力を行います。\r\nよろしいですか？"))
    {
        obj.edit_mode.value = "2";
        obj.method = "post";
        obj.action = "result_list.php";
        obj.submit();
     }
  }

  function fnAnalyzeDownload()
  {
    if (window.confirm("集団分析結果を出力を行います。\r\nよろしいですか？"))
    {
      const a = document.createElement('a');
      a.href = '<?php echo $analyzeFilePath . $analyzeFileName; ?>';
      a.download = '<?php echo $analyzeFileName; ?>';
      a.click();
    }
  }

  function fnPaging(page)
  {
    fnSubmit(page);
  }

  function fnPageMove()
  {
    var obj = document.result_list;

    fnSubmit(obj.txt_page_no.value);
  }

  function fnBusyoSort(sortVal)
  {
    var obj = document.result_list;
    obj.busyo_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort(sortVal)
  {
    var obj = document.result_list;
    obj.analyze_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort2(sortVal)
  {
    var obj = document.result_list;
    obj.analyze_sort2.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort3(sortVal)
  {
    var obj = document.result_list;
    obj.analyze_sort3.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort4(sortVal)
  {
    var obj = document.result_list;
    obj.analyze_sort4.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnAnalyzeSort5(sortVal)
  {
    var obj = document.result_list;
    obj.analyze_sort5.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnNameSort(sortVal)
  {
    var obj = document.result_list;
    obj.name_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnKnameSort(sortVal)
  {
    var obj = document.result_list;
    obj.kname_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnSexSort(sortVal)
  {
    var obj = document.result_list;
    obj.sex_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnBymdSort(sortVal)
  {
    var obj = document.result_list;
    obj.bymd_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnResultPrintSort(sortVal)
  {
    var obj = document.result_list;
    obj.result_print_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnResultConsentSort(sortVal)
  {
    var obj = document.result_list;
    obj.result_consent_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnDoctorInterviewSort(sortVal)
  {
    var obj = document.result_list;
    obj.doctor_interview_sort.value = fnSortVal(sortVal);
    fnSubmit(1);
  }

  function fnEDateSort(sortVal)
  {
    var obj = document.result_list;
    obj.edate_sort.value = fnSortVal(sortVal);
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

  function fnFileListPrint()
  {
    wTop = window.screenTop + (top.window.innerHeight / 2) - (480 / 2);
    wLeft = window.screenLeft + (top.window.innerWidth / 2) - (800 / 2);

     window.open("result_print_direct.php",
                 "",
                 "width=800px, height=480px," + "top=" + wTop + ",left=" + wLeft + ";"
                );
  }

  function fnSubmit(page)
  {
    var obj = document.result_list;
    obj.edit_mode.value = "";

    obj.txt_page_no.value = page;
    obj.method = "post";
    obj.action = "result_list.php";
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
 <form name="result_list" method="post" action="">
  <table id="main" class="ta-s" style="margin-left:35px;" width="1000">
   <tr height="5"></tr>
   <tr>
    <td class="ta-s" nowrap>
<?php
    $disButton = "nodisButton";
    $disabled = "";
    if ($dataCount == 0)
    {
        $disButton = "disButton";
        $disabled = " disabled";
    }
?>
     <input type="button" id="nodisButton" onclick="fnSearchChange();" value="検索条件変更">
<?php
$btnDisabledAnalyze = "disButton";
$disabledAnalyze = "disabled";
if ($dataCount > 0 && $analyzeDownloadFlg == 1)
{
    $btnDisabledAnalyze = "nodisButton";
    $disabledAnalyze = " ";
}
$btnDisabledResult = "disButton";
$disabledResult = "disabled";
if ($dataCount > 0 && $resultDownloadFlg == 1 && strtotime($resultDownloadDate) >= strtotime(date("Y-m-d", time())))
{
    $btnDisabledResult = "nodisButton";
    $disabledResult = " ";
}
if ($resultConsentFlg == 1)
{
    echo '<input type="button" id="nodisButtonW" onclick="fnConsentDownload();" value="結果通知同意一覧出力">';
}
else if ($doctorInterviewFlg == 1)
{
    echo '<input type="button" id="nodisButtonW" onclick="fnDoctorInterviewDownload();" value="医師面談受否一覧出力">';
}
?>
     <input type="button" id="<?php echo $btnDisabledResult; ?>" onclick="fnPrintCompany('<?php echo $_SESSION["AUTH_COMPANY_CD"]; ?>');" value="受診結果出力" <?php echo $disabledResult; ?>>
     <input type="button" id="<?php echo $btnDisabledAnalyze; ?>" onclick="fnAnalyzeDownload();" value="集団分析出力" <?php echo $disabledAnalyze; ?>>
    </td>
    <td class="ta-e" nowrap>
<?php
    echo $dispMsg['MSG_SEARCH_RESULT'] . '：' . $dataCount . $dispMsg['MSG_SEARCH_COUNT'] . '&nbsp;&nbsp;';
?>
    </td>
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
    echo '<th width="110"><span><a href="javascript:fnBusyoSort(\''. $busyoSort . '\')">' . $dispMsg['COL_BUSYO'] . '</a>' . setSortStr($busyoSort) . '</span></th>';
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
    echo '<th width="50"><span><a href="javascript:fnSexSort(\''. $sexSort . '\')">' . $dispMsg['COL_SEX'] . '</a>' . setSortStr($sexSort) . '</span></th>';
    echo '<th width="90"><span><a href="javascript:fnBymdSort(\''. $bymdSort . '\')">' . $dispMsg['COL_BYMD'] . '</a>' . setSortStr($bymdSort) . '</span></th>';
    echo '<th width="90"><span><a href="javascript:fnEDateSort(\''. $eDateSort . '\')">受診完了日</a>' . setSortStr($eDateSort) . '</span></th>';
    echo '<th width="90"><span><a href="javascript:fnResultPrintSort(\''. $resultPrintSort . '\')">受診結果出力</a>' . setSortStr($resultPrintSort) . '</span></th>';
    if ($resultConsentFlg == 1)
    {
        echo '<th width="100"><span><a href="javascript:fnResultConsentSort(\''. $resultConsentSort . '\')">' . $dispMsg['COL_RESULT_CONSENT'] . '</a>' . setSortStr($resultConsentSort) . '</span></th>';
    }
    else if ($doctorInterviewFlg == 1)
    {
        echo '<th width="100"><span><a href="javascript:fnDoctorInterviewSort(\''. $doctorInterviewSort . '\')">医師面談受否</a>' . setSortStr($doctorInterviewSort) . '</span></th>';
    }
    echo '</tr>';
    echo '</thead>';

    try { 
        $dba = new DbAccessor();
        $dba->initialize();

        $sql = 'SELECT T1.AUTH_INFO,
                       T2.PERSON_NO,
                       T2.NAME,
                       T2.KNAME,
                       T2.SEX,
                       T2.BYMD,
                       T3.COMPANY_CD,
                       T3.COMPANY_NAME,
                       T4.BUMON_CD,
                       T4.BUMON_NAME,
                       T1.STRESS_STATUS_CD,
                       T5.STRESS_STATUS_STR,
                       T5.FONT_COLOR,
                       T1.STRESS_STATE,
                       T1.DOCTOR_COMMENT,
                       T1.JUDGE_FIXED,
                       T1.RESULT_PRINT_FLG,
                       T1.RESULT_OK_FLG,
                       T1.CHECK_DAIRI_FLG,
                       T1.DOCTOR_INTERVIEW_OK_FLG,
                       T1.UPDATE_DATE,
                       T1.UPDATE_ID,
                       T2.ANALYS_GROUP_CD,
                       T2.ANALYS_GROUP_CD2,
                       T2.ANALYS_GROUP_CD3,
                       T2.ANALYS_GROUP_CD4,
                       T2.ANALYS_GROUP_CD5,
                       T1.CHECK_EDATE,
                       T6.CHECK_RESULT_LOB
                FROM CHECK_RESULT_INFO T1 
                        INNER JOIN EXAMINEE_INFO T2 ON T1.AUTH_INFO = T2.AUTH_INFO
                            INNER JOIN M_COMPANY T3 ON T2.COMPANY_CD = T3.COMPANY_CD
                                INNER JOIN M_BUMON T4 ON T2.COMPANY_CD = T4.COMPANY_CD AND T2.BUMON_CD = T4.BUMON_CD
                                    INNER JOIN M_STRESS_STATUS T5 ON T1.STRESS_STATUS_CD = T5.STRESS_STATUS_CD
                                        INNER JOIN CHECK_RESULT T6 ON T1.AUTH_INFO = T6.AUTH_INFO'
                . $whereStr;

        $orderByStr = "";
        if (strlen($busyoSort) == 0 && strlen($nameSort) == 0
                && strlen($knameSort) == 0 && strlen($sexSort) == 0
                    && strlen($bymdSort) == 0 && strlen($resultPrintSort) == 0
                        && strlen($resultConsentSort) == 0 && strlen($analyzeSort) == 0
                            && strlen($analyzeSort2) == 0 && strlen($analyzeSort3) == 0
                                && strlen($analyzeSort4) == 0 && strlen($analyzeSort5) == 0
                                    && strlen($eDateSort) == 0 && strlen($doctorInterviewSort) == 0)
        {
            $orderByStr = " ORDER BY T2.COMPANY_CD, T2.BUMON_CD, T2.PERSON_NO";
        }

        if (strlen($busyoSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.BUMON_CD" . $busyoSort;
            }
            else
            {
                $orderByStr .= ",T2.BUMON_CD" . $busyoSort;
            }
        }
        if (strlen($analyzeSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.ANALYS_GROUP_CD" . $analyzeSort;
            }
            else
            {
                $orderByStr .= ",T2.ANALYS_GROUP_CD" . $analyzeSort;
            }
        }
        if (strlen($analyzeSort2) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.ANALYS_GROUP_CD2" . $analyzeSort2;
            }
            else
            {
                $orderByStr .= ",T2.ANALYS_GROUP_CD2" . $analyzeSort2;
            }
        }
        if (strlen($analyzeSort3) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.ANALYS_GROUP_CD3" . $analyzeSort3;
            }
            else
            {
                $orderByStr .= ",T2.ANALYS_GROUP_CD3" . $analyzeSort3;
            }
        }
        if (strlen($analyzeSort4) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.ANALYS_GROUP_CD4" . $analyzeSort4;
            }
            else
            {
                $orderByStr .= ",T2.ANALYS_GROUP_CD4" . $analyzeSort4;
            }
        }
        if (strlen($analyzeSort5) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.ANALYS_GROUP_CD5" . $analyzeSort5;
            }
            else
            {
                $orderByStr .= ",T2.ANALYS_GROUP_CD5" . $analyzeSort5;
            }
        }
        if (strlen($nameSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.NAME" . $nameSort;
            }
            else
            {
                $orderByStr .= ",T2.NAME" . $nameSort;
            }
        }
        if (strlen($knameSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.KNAME" . $knameSort;
            }
            else
            {
                $orderByStr .= ",T2.KNAME" . $knameSort;
            }
        }
        if (strlen($sexSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.SEX" . $sexSort;
            }
            else
            {
                $orderByStr .= ",T2.SEX" . $sexSort;
            }
        }
        if (strlen($bymdSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T2.BYMD" . $bymdSort;
            }
            else
            {
                $orderByStr .= ",T2.BYMD" . $bymdSort;
            }
        }
        if (strlen($eDateSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.CHECK_EDATE" . $eDateSort;
            }
            else
            {
                $orderByStr .= ",T1.CHECK_EDATE" . $eDateSort;
            }
        }
        if (strlen($resultPrintSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.RESULT_PRINT_FLG" . $resultPrintSort;
            }
            else
            {
                $orderByStr .= ",T1.RESULT_PRINT_FLG" . $resultPrintSort;
            }
        }
        if (strlen($resultConsentSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.RESULT_OK_FLG" . $resultConsentSort;
            }
            else
            {
                $orderByStr .= ",T1.RESULT_OK_FLG" . $resultConsentSort;
            }
        }
        if (strlen($doctoreInterviewSort) > 0)
        {
            if (strlen($orderByStr) == 0)
            {
                $orderByStr = " ORDER BY T1.DOCTOR_INTERVIEW_OK_FLG" . $doctoreInterviewSort;
            }
            else
            {
                $orderByStr .= ",T1.DOCTOR_INTERVIEW_OK_FLG" . $doctoreInterviewSort;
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
            echo '<td nowrap title="' . $data['NAME'] . '">' . getDispValue($data['NAME'], 16) . '</td>';
            echo '<td nowrap title="' . $data['KNAME'] . '">' . getDispValue($data['KNAME'], 16) . '</td>';
            $sexDisp = $dispMsg['SEL_MAN'];
            if ($data['SEX'] != 1)
            {
                $sexDisp = $dispMsg['SEL_WOMEN'];
            }
            echo '<td class="ta-c" nowrap>' . $sexDisp . '</td>';
            echo '<td class="ta-c" nowrap>' . date('Y/n/j', strtotime($data['BYMD'])) . '</td>';
            echo '<td class="ta-c" nowrap>' . date('Y/n/j', strtotime($data['CHECK_EDATE'])) . '</td>';
            $val = $dispMsg['MSG_PRINT_NONE'];
            if ($data['RESULT_PRINT_FLG'])
            {
                $val = $dispMsg['MSG_PRINT_FINISHED'];
            }
            if ($resultConsentFlg == 1)
            {
                if ($data['RESULT_OK_FLG'] == 1 && strtotime($resultDownloadDate) >= strtotime(date("Y-m-d", time())))
                {
                    if ($resultDownloadFlg == 1)
                    {
                        echo '<td class="ta-c" nowrap><a href="javascript:void(0)" onclick="fnPrintPerson(\'' . rawurlencode($data['AUTH_INFO']) . '\')">' . $val . '</a></td>';
                    }
                    else
                    {
                        echo '<td class="ta-c" nowrap>' . $val . '</td>';
                    }
                }
                else
                {
                    echo '<td class="ta-c" nowrap>不可</td>';
                }
                $val = "未設定";
                if ($data['RESULT_OK_FLG'] == 1)
                {
                    $val = "同意有";
                }
                else if ($data['RESULT_OK_FLG'] == 2)
                {
                    $val = "同意無";
                }
                else if ($data['RESULT_OK_FLG'] == 3)
                {
                    $val = "再";
                }
                echo '<td class="ta-c" nowrap>' . $val . '</td>';
            }
            else if ($doctorInterviewFlg == 1)
            {
                if ($data['DOCTOR_INTERVIEW_OK_FLG'] == 1 && strtotime($resultDownloadDate) >= strtotime(date("Y-m-d", time())))
                {
                    if ($resultDownloadFlg == 1)
                    {
                        echo '<td class="ta-c" nowrap><a href="javascript:void(0)" onclick="fnPrintPerson(\'' . rawurlencode($data['AUTH_INFO']) . '\')">' . $val . '</a></td>';
                    }
                    else
                    {
                        echo '<td class="ta-c" nowrap>' . $val . '</td>';
                    }
                }
                else
                {
                    echo '<td class="ta-c" nowrap>不可</td>';
                }
                $val = "対象外";
                if ($data['DOCTOR_INTERVIEW_OK_FLG'] == 0 && isset($data['STRESS_STATE']) && intval($data['STRESS_STATE']) > 4)
                {
                    $val = "未設定";
                }
                if ($data['DOCTOR_INTERVIEW_OK_FLG'] == 1)
                {
                    $val = "受ける";
                }
                else if ($data['DOCTOR_INTERVIEW_OK_FLG'] == 2)
                {
                    $val = "受けない";
                }
                echo '<td class="ta-c" nowrap>' . $val . '</td>';
            }
            else
            {
                if ($resultDownloadFlg == 1)
                {
                    echo '<td class="ta-c" nowrap><a href="javascript:void(0)" onclick="fnPrintPerson(\'' . rawurlencode($data['AUTH_INFO']) . '\')">' . $val . '</a></td>';
                }
                else
                {
                    echo '<td class="ta-c" nowrap>' . $val . '</td>';
                }
            }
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
  <input type="hidden" name="busyo_nm" value="<?php echo $busyoNm; ?>">
  <input type="hidden" name="analyze_nm" value="<?php echo $analyzeNm; ?>">
  <input type="hidden" name="name" value="<?php echo $name; ?>">
  <input type="hidden" name="kname" value="<?php echo $kname; ?>">
  <input type="hidden" name="sex" value="<?php echo $sex; ?>">
  <input type="hidden" name="bymd" value="<?php echo $bymd; ?>">
  <input type="hidden" name="print" value="<?php echo $print; ?>">
  <input type="hidden" name="concent" value="<?php echo $concent; ?>">
  <input type="hidden" name="interview" value="<?php echo $interview; ?>">
  <input type="hidden" name="examinee_end_s" value="<?php echo $eDateS; ?>">
  <input type="hidden" name="examinee_end_e" value="<?php echo $eDateE; ?>">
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
  <input type="hidden" name="result_print_sort" value="<?php echo $resultPrintSort; ?>">
  <input type="hidden" name="result_consent_sort" value="<?php echo $resultConsentSort; ?>">
  <input type="hidden" name="doctor_interview_sort" value="<?php echo $doctorInterviewSort; ?>">
  <input type="hidden" name="edate_sort" value="<?php echo $eDateSort; ?>">
  <input type="hidden" name="print_person" value="">
  <input type="hidden" name="print_consent" value="">
  <input type="hidden" name="print_examination" value="">
  <input type="hidden" name="print_company" value="">
  <input type="hidden" name="print_group" value="">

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
