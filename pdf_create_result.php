<?php
    include_once('cls/DbAccessor.php');
    include_once('cls/IniFile.php');
    include_once('cls/ResultInfoPdfCreator.php');
    include_once('cls/Parameter.php');
    include_once('cls/ProcNendo.php');

    $ins = IniFile::getInstance();
    $ins->init();
    $printMode = $ins->getValue('printmode', 'MODE');

    session_start();

    // パラメータ取得
    $pamObj = new Parameter($_GET, $_POST);
    $authId = rawurldecode($pamObj->getParameter('auth_id'));
    $companyCd = $_SESSION["PHP_AUTH_USER"];
    $busyoCds = $pamObj->getParameter('busyo_cd');
    $delFlg = $pamObj->getParameter('del_flg');
    $eDateS = $pamObj->getParameter('exa_date_s');
    $eDateE = $pamObj->getParameter('exa_date_e');
    $printSts = $pamObj->getParameter('print_sts');
    $printTarget[0] = $pamObj->getParameter('print_person');
    $printTarget[1] = $pamObj->getParameter('print_consent');
    $printTarget[2] = $pamObj->getParameter('print_examination');
    $printTarget[3] = $pamObj->getParameter('print_company');
    $printTarget[4] = $pamObj->getParameter('print_group');
    $chkStress = $pamObj->getParameterArray('chk_stress');

    $errStr = "";
    if (strlen($authId) > 0)
    {
        if (strlen($_SESSION["RESULT_PRINT"]) == 0 || $_SESSION["RESULT_PRINT"] != "print go")
        {
            $errStr = "不正な操作です。";
        }
    }

    if (strlen($errStr) == 0)
    {
        set_time_limit(120);

        // 処理年度を取得
        $clsProc = new ProcNendo();
        $procNendo = $clsProc->getProcNendo();
        if ($procNendo == -1)
        {
            exit();
        }

        if (strlen($busyoCds) > 0)
        {
            $busyoCdList = explode(",", $busyoCds);
        }

        $pdf = new ResultInfoPdfCreator();
        $pdf->pdf_create($printTarget, $authId, $companyCd, $busyoCdList, $eDateS, $eDateE, $printSts, $chkStress, $procNendo);

        $_SESSION["RESULT_PRINT"] = "";

        if ($printMode == "1")
        {
            exit();
        }
    }
?>
 <script type="text/javascript">
 <!--
<?php
    if (strlen($errStr) > 0)
    {
        echo 'alert("' . $errStr . '");';
        echo 'exit();';
    }
?>
 // -->
 </script>
