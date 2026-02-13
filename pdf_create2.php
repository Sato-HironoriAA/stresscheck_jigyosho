<?php
    include_once('cls/DbAccessor.php');
//    include_once('cls/CheckInfoPdfCreator.php');
    include_once('cls/CheckInfoPdfCreator2.php');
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
    $printTarget[0] = $pamObj->getParameter('print_info');
    $printTarget[1] = $pamObj->getParameter('print_check');
    $examinePaper = $pamObj->getParameter('examinePaper');
    $printSts = $pamObj->getParameter('print_sts');
    $printFormat = $pamObj->getParameter('print_format');
    $noExamine = $pamObj->getParameter('no_examine');

    session_start();

    // 処理年度を取得
    $clsProc = new ProcNendo();
    $procNendo = $clsProc->getProcNendo();
    if ($procNendo == -1)
    {
        exit();
    }

//    $pdf = new CheckInfoPdfCreator();
    $pdf = new CheckInfoPdfCreator2();
    if (strlen($authId) > 0)
    {

        $pdf->pdf_create_person($printTarget, $authId, $printFormat, $procNendo, $noExamine);
    }
    else if (strlen($companyCd) > 0
                && strlen($busyoCds) > 0)
    {
        $busyoCdList = explode(",", $busyoCds);

        $pdf->pdf_create_busyo($printTarget, $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $printFormat, $procNendo, $noExamine);
    }
    else if (strlen($companyCd) > 0)
    {
        $pdf->pdf_create_company($printTarget, $companyCd, $delFlg, $examinePaper, $printSts, $printFormat, $procNendo, $noExamine);
    }
    else
    {
        $pdf->pdf_create_all($printTarget, $delFlg, $examinePaper, $printSts, $printFormat, $procNendo, $noExamine);
    }

    if ($printMode == "1")
    {
        exit();
    }
?>
