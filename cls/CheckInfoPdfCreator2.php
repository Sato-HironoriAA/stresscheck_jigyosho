<?php
include_once('fpdf/japanese.php');
include_once('IniFile.php');
include_once('Barcode.php');
include_once('qrcd/qrcode_img.php');
include_once('qrcd/qrcode.php');

class CheckInfoPdfCreator2
{
    private $pdf;
    private $dba;
    
    public function __construct()
    {
        if (!$this->dba)
        {
            $this->dba = new DbAccessor();
            $this->dba->initialize();
        }
    }

    function __destruct()
    {
        if ($this->dba)
        {
            $this->dba->close();
        }
    }

    /*
    // 個人指定
    */
    public function pdf_create_person($target, $authId, $printFormat, $procNendo, $noExamine)
    {
        $this->pdf = new PDF_Japanese('P', 'mm', 'A4');
        $this->pdf_init();
        $result = $this->getData($authId, "", NULL, "", "", "", $procNendo);
        while ($data = $this->dba->getFetchArray($result))
        {
            $this->pdf_create($target, $data, $printFormat, $noExamine);
        }
        $this->pdf_output();

        $this->updateExamineePrint($authId, "", NULL, "", "", "", $procNendo);
    }
    
    /*
    // 事業所＋部署指定
    */
    public function pdf_create_busyo($target, $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $printFormat, $procNendo, $noExamine)
    {
//        $dir_name = './tmp/' . $companyCd . '/ExamineeInfo/' . $procNendo . '/ストレスチェック/';
        $dir_name = './tmp/' . $companyCd . '/ExamineeInfo/' . $procNendo . '/StressCheckGuide/';
        if (file_exists($dir_name))
        {
            //ディレクトリ削除
            $this->unlinkRecursive($dir_name, true);
        }

        mkdir($dir_name, 0777, true);

        $result = $this->getData("", $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $procNendo);
        while ($data = $this->dba->getFetchArray($result))
        {
            $this->pdf = new PDF_Japanese('P', 'mm', 'A4');
            $this->pdf_init();

            $this->pdf_create($target, $data, $printFormat, $noExamine);
            $this->pdf_outputPerson($data, $dir_name);
        }

        $this->updateExamineePrint("", $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $procNendo);

        // ファイルを圧縮
        $fileName = 'ストレスチェック受診案内.zip';
        chdir('./tmp/' . $companyCd . '/ExamineeInfo/' . $procNendo . '/');
        exec("zip -rj {$fileName} .");

        // 圧縮したファイルをダウンロードさせる
        header('Pragma: public');
        header('Cache-control: private, must-revalidate');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Type: application/octet-stream;');
        readfile($fileName);

        // 消す
        unlink($fileName);
    }
    
    /*
    // 事業所のみ指定
    */
    public function pdf_create_company($target, $companyCd, $delFlg, $examinePaper, $printSts, $printFormat, $procNendo, $noExamine)
    {
        $this->pdf = new PDF_Japanese('P', 'mm', 'A4');
        $this->pdf_init();
        $result = $this->getData("", $companyCd, NULL, $delFlg, $examinePaper, $printSts, $procNendo);
        while ($data = $this->dba->getFetchArray($result))
        {
            $this->pdf_create($target, $data, $printFormat, $noExamine);
        }
        $this->pdf_output();
        
        $this->updateExamineePrint("", $companyCd, NULL, $delFlg, $examinePaper, $printSts, $procNendo);
    }
    
    /*
    // 指定なし
    */
    public function pdf_create_all($target, $delFlg, $examinePaper, $printSts, $printFormat, $procNendo, $noExamine)
    {
        $this->pdf = new PDF_Japanese('P', 'mm', 'A4');
        $this->pdf_init();
        $result = $this->getData("", "", NULL, $delFlg, $examinePaper, $printSts, $procNendo);
        while ($data = $this->dba->getFetchArray($result))
        {
            $this->pdf_create($target, $data, $printFormat, $noExamine);
        }
        $this->pdf_output();
        
        $this->updateExamineePrint("", "", NULL, $delFlg, $examinePaper, $printSts, $procNendo);
    }

    private function getData($authId, $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $procNendo)
    {
        $whereStr = $this->createWhereStr($authId, $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $procNendo);

        try { 
            //$dba = new DbAccessor();
            //$dba->initialize();

            $result = $this->dba->getData('SELECT T1.AUTH_INFO,
                                            T1.EXAMINEE_NENDO,
                                            T1.PERSON_NO,
                                            T1.NAME,
                                            T1.KNAME,
                                            T1.COMPANY_CD,
                                            T2.COMPANY_NAME,
                                            T1.BUMON_CD,
                                            T3.BUMON_NAME,
                                            T1.SEX,
                                            T1.BYMD,
                                            T1.BYMD2,
                                            T1.URL,
                                            T1.EXAMINEE_DATE_FROM,
                                            T1.EXAMINEE_DATE_TO,
                                            T1.IS_EXAMINE,
                                            T1.IS_EXAMINE_PAPER,
                                            T4.EXAMINEE_AUTH_ID
                                 FROM EXAMINEE_INFO T1 INNER JOIN
                                        M_COMPANY T2 ON
                                            T1.COMPANY_CD = T2.COMPANY_CD
                                                INNER JOIN M_BUMON T3 ON T1.COMPANY_CD = T3.COMPANY_CD AND T1.BUMON_CD = T3.BUMON_CD
                                                    INNER JOIN EXAMINEE_AUTH_INFO T4 ON T1.AUTH_INFO = T4.AUTH_INFO'
                                 . $whereStr .
                                 ' ORDER BY T1.COMPANY_CD, T1.BUMON_CD, T1.PERSON_NO');

            //$dba->close();
            
            return $result;
        } catch (Exception $e) { 
          echo $e->getMessage();
        }
    }

    private function updateExamineePrint($authId, $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $procNendo)
    {
        $whereStr = $this->createWhereStr($authId, $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $procNendo);

        try { 
            //$dba = new DbAccessor();
            //$dba->initialize();

            $result = $this->dba->updateData('UPDATE EXAMINEE_INFO T1 SET T1.EXAMINEE_PRINT_FLG = 1 '
                                                . $whereStr . ' AND T1.EXAMINEE_DATE_FROM IS NOT NULL AND T1.EXAMINEE_DATE_TO IS NOT NULL'
                                            );

            //$dba->close();
        } catch (Exception $e) { 
          echo $e->getMessage();
        }
    }

    private function createWhereStr($authId, $companyCd, $busyoCdList, $delFlg, $examinePaper, $printSts, $procNendo)
    {

        try { 
            //$dba = new DbAccessor();
            //$dba->initialize();

            // 当年度を取得
            $nendo = $procNendo;

            //$dba->close();
        } catch (Exception $e) { 
          echo $e->getMessage();
        }

        $whereStr = ' WHERE T1.EXAMINEE_NENDO = ' . $nendo;
        if (strlen($authId) > 0)
        {
            $whereStr .= ' AND T1.AUTH_INFO ="' . $authId . '" ';
        }
        if (strlen($companyCd) > 0)
        {
            $whereStr .= ' AND T1.COMPANY_CD ="' . $companyCd . '" ';
        }
        if (isset($busyoCdList))
        {
            if (count($busyoCdList) == 1)
            {
                $whereStr .= ' AND T1.BUMON_CD ="' . $busyoCdList[0] . '" ';
            }
            else if (count($busyoCdList) == 2)
            {
                if ($busyoCdList[0] > $busyoCdList[1])
                {
                    $whereStr .= ' AND T1.BUMON_CD BETWEEN "' . $busyoCdList[1] . '" AND "' . $busyoCdList[0] . '"';
                }
                else
                {
                    $whereStr .= ' AND T1.BUMON_CD BETWEEN "' . $busyoCdList[0] . '" AND "' . $busyoCdList[1] . '"';
                }
            }
        }
        if (strlen($delFlg) == 0 || (strlen($delFlg) > 0 && $delFlg == "0"))
        {
            $whereStr .= ' AND T1.EXAMINEE_DEL_FLG = 0';
        }
        if (strlen($examinePaper) > 0 && $examinePaper == "1")
        {
            $whereStr .= ' AND T1.IS_EXAMINE_PAPER = 0';
        }
        else if (strlen($examinePaper) > 0 && $examinePaper == "2")
        {
            $whereStr .= ' AND T1.IS_EXAMINE_PAPER = 1';
        }
        else if (strlen($examinePaper) > 0 && $examinePaper == "3")
        {
            $whereStr .= ' AND T1.IS_EXAMINE_PAPER = 2';
        }
        if (strlen($printSts) > 0)
        {
            if ($printSts == "1")
            {
                $whereStr .= ' AND T1.EXAMINEE_PRINT_FLG = 0';
            }
            else if ($printSts == "2")
            {
                $whereStr .= ' AND T1.EXAMINEE_PRINT_FLG = 1';
            }
        }

        return $whereStr;
    }
    
    private function pdf_init()
    {
        // Noticeエラー非表示
        //error_reporting(E_ALL & ~E_NOTICE);
        error_reporting(E_ALL ^ E_DEPRECATED);
         
        // PDFインスタンス作成
        //$this->pdf = new PDF_Japanese('P', 'mm', 'A4');
 
        // UTF-16フォントロード
        $this->pdf->AddUniJISFont('MS-Mincho','UniJIS_Mincho');
        $this->pdf->AddUniJISFont('MS-Gothic','UniJIS_Gothic');

        // 文字書き込み：明朝体
        $this->pdf->SetFont('UniJIS_Mincho', '', 11);
        $this->pdf->SetTextColor(0,0,0);

        // 文字書き込み：ゴシック体
        /*$this->pdf->SetFont('UniJIS_Gothic', '', 12);
        $this->pdf->SetTextColor(0,0,0);*/
    }
    
    private function pdf_create($target, $data, $printFormat, $noExamine)
    {
        $margin = 3.7;

        // 案内文のみ
        if ($target[0] == "1" && $target[1] != "1")
        {
            if ($printFormat == "0")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkInfo.pdf');
            }
            else if ($printFormat == "1")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkInfoSpe.pdf');
            }
            else if ($printFormat == "2")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkInfoSpe2.pdf');
            }
        }
        // 問診票のみ
        else if ($target[1] == "1" && $target[0] != "1")
        {
            if ($printFormat == "0")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkOMR.pdf');
            }
            else if ($printFormat == "1")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkOMRSpe.pdf');
            }
            else if ($printFormat == "2")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkOMRSpe2.pdf');
            }
        }
        // 案内文+問診票
        else if ($target[0] == "1" && $target[1] == "1")
        {
            if ($printFormat == "0")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkInfoOMR_all.pdf');
            }
            else if ($printFormat == "1")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkInfoOMRSpe_all.pdf');
            }
            else if ($printFormat == "2")
            {
                $pageno = $this->pdf->setSourceFile('pdf_template/checkInfoOMRSpe2_all.pdf');
            }
        }

        // 案内文
        if ($target[0] == "1")
        {
            $this->pdf->AddPage();
            $tplidx = $this->pdf->ImportPage(1);
            $this->pdf->useTemplate($tplidx);

            $this->pdf->SetFont('UniJIS_Mincho', '', 12);

            $fontSize = 10;
            $marge    = 10;
            $x        = 165;
            $y        = 10;
            $height   = 10;
            $width    = 0.4;
            $angle    = 0;
            $code     = $data['EXAMINEE_AUTH_ID'];
            $type     = 'code39';
            $black    = '000000';
            Barcode::fpdf($this->pdf, $black, $x, $y, $angle, $type, array('code'=>$code), $width, $height);

            $this->pdf->SetFont('UniJIS_Mincho', '', 11);
            $this->pdf->SetTextColor(0,0,0);

            $this->pdf_text($data['COMPANY_NAME'], 21.5, 20, $margin);

            $this->pdf_text($data['BUMON_NAME'], 28, 20, $margin);

            $this->pdf_text($data['NAME'] . ' (' . $data['KNAME'] . ')', 34.8, 20, $margin);

            $this->setFontSize(11);
            
            $posX = 68;
            $posY = 76.5;
            $posYMargin = 5.75;
            
            $this->pdf_text($data['NAME'], $posY, $posX, $margin);

            $posY = $posY + $posYMargin;
            $this->pdf_text($data['KNAME'], $posY, $posX, $margin);

            $sex = '男';
            if ($data['SEX'] == "2")
            {
                $sex = '女';
            }
            $posY = $posY + $posYMargin;
            $this->pdf_text($sex, $posY, $posX, $margin);

            $str = date('Y/n/j', strtotime($data['BYMD']));
            $posY = $posY + $posYMargin;
            $this->pdf_text($str, $posY, $posX, $margin);

            $bymd = floor((int)(date('Ymd') - date('Ymd', strtotime($data['BYMD']))) / 10000);
            $bymd .= "歳";
            $posY = $posY + $posYMargin;
            $this->pdf_text($bymd, $posY, $posX, $margin);

            $posY = $posY + $posYMargin;
            $this->pdf_text($data['COMPANY_NAME'], $posY, $posX, $margin);

            $posY = $posY + $posYMargin;
            $this->pdf_text($data['BUMON_NAME'], $posY, $posX, $margin);

            $startDate = $this->convGtJDate(date('Y/m/d', strtotime($data['EXAMINEE_DATE_FROM'])));
            $endDate = $this->convGtJDate(date('Y/m/d', strtotime($data['EXAMINEE_DATE_TO'])));

            $str = $startDate . '～' . $endDate;
            $posY = $posY + $posYMargin;
            $this->pdf_text($str, $posY, $posX, $margin);

            if ($data['IS_EXAMINE_PAPER'] == "0" || $data['IS_EXAMINE_PAPER'] == "2")
            {
                $posY = $posY + $posYMargin;
                $this->pdf_text($data['EXAMINEE_AUTH_ID'], $posY, $posX, $margin);

                $posY = $posY + $posYMargin;
                $str = (intval(date('Ymd', strtotime($data['BYMD2']))) + 
                            intval($data['PERSON_NO']) + intval($data['EXAMINEE_NENDO'])) * 2;
                //$str = date('Ymd', strtotime($data['BYMD2']));
                $this->pdf_text(strval($str), $posY, $posX, $margin);
            }
            else
            {
                $posY = $posY + $posYMargin;
                $this->pdf_text('※問診票での受診のため記載しておりません。', $posY, $posX, $margin);
                $posY = $posY + $posYMargin;
                $this->pdf_text('同上', $posY, $posX, $margin);
            }

            // ｢受診しない｣を表示しない場合は、受診しないに関する説明を塗りつぶす
            if ($noExamine == '1')
            {
                $this->pdf->SetFillColor(255, 255, 255);
                $this->pdf->Rect(10, 151, 200, 20, 'F');
            }

            $this->pdf->SetFont('UniJIS_Gothic', '', 11);
            $this->pdf->SetTextColor(0,0,255);
            
            $posX = 37;
            $posY = 182;
            if ($data['IS_EXAMINE_PAPER'] == "0" || $data['IS_EXAMINE_PAPER'] == "2")
            {
                // ｢stresscheck/｣部分を塗りつぶす
                $this->pdf->SetFillColor(255, 255, 255);
                $this->pdf->Rect(89.5, 181, 100, 5, 'F');
            }
            else
            {
                // 紙受診の場合、URLを塗りつぶす
                $this->pdf->SetFillColor(255, 255, 255);
                $this->pdf->Rect(37, 181, 100, 5, 'F');
            }

            // QRコード
            if ($data['IS_EXAMINE_PAPER'] == "0" || $data['IS_EXAMINE_PAPER'] == "2")
            {

                set_time_limit(0);
                Header("Content-type: image/png");
                $imgfile = 'tmp/QR' . $data['EXAMINEE_AUTH_ID'] . '.png';

                $url = $data['URL'] . '/stresscheck/index.php?userid=' . $data['EXAMINEE_AUTH_ID'] . '&password=' . 
                       (intval(date('Ymd', strtotime($data['BYMD2']))) + intval($data['PERSON_NO']) + intval($data['EXAMINEE_NENDO'])) * 2;

                $qrCd = new Qrcode_image;
                $qrCd->set_module_size(4);
                $qrCd->set_quietzone(4);
                $qrCd->qrcode_image_out($url, "png", $imgfile);

                $posX = 36;
                $posY = 192;
                $this->pdf->Image($imgfile, $posX, $posY, 20.0);
                unlink($imgfile);
            }
            else
            {
                //$this->pdf_text('－', 187.5, 36, $margin);
            }
            
            $posX = 38;
            if ($printFormat == "0")
            {
                $posY = 222;
            }
            else if ($printFormat == "1")
            {
                $posY = 171;
            }
            else if ($printFormat == "2")
            {
                $posY = 191;
            }
            //$this->pdf_text('http://kenko-akita.jp/', $posY, $posX, $margin);

            // 2ページ目
            $this->pdf->AddPage();
            $tplidx = $this->pdf->ImportPage(2);
            $this->pdf->useTemplate($tplidx);
        }

        // 問診票
        //if ($target[1] == "1" && $data['IS_EXAMINE_PAPER'] == "1")
        if ($target[1] == "1")
        {
            // 1ページ目
            $this->pdf->AddPage();
            if ($target[0] == "1" && $target[1] == "1")
            {
                $tplidx = $this->pdf->ImportPage(3);
            }
            else
            {
                $tplidx = $this->pdf->ImportPage(1);
            }
            $this->pdf->useTemplate($tplidx);

            $this->pdf->SetFont('UniJIS_Mincho', '', 12);
            $this->pdf->SetTextColor(0,0,0);

            $fontSize = 10;
            $marge    = 10;
            $x        = 175;
            $y        = 8;
            $height   = 9;
            $width    = 0.25;
            $angle    = 0;
            $code     = $data['EXAMINEE_AUTH_ID'] . ' p1';
            $type     = 'code39';
            $black    = '000000';
            Barcode::fpdf($this->pdf, $black, $x, $y, $angle, $type, array('code'=>$code), $width, $height);

            $this->pdf->SetFont('UniJIS_Mincho', '', 11);

            $this->pdf_text($data['NAME'], 30.5, 68, $margin);

            $this->pdf_text($data['KNAME'], 35.8, 68, $margin);

            $sex = '男';
            if ($data['SEX'] == "2")
            {
                $sex = '女';
            }
            $this->pdf_text($sex, 40.9, 68, $margin);

            $str = date('Y/n/j', strtotime($data['BYMD']));
            $this->pdf_text($str, 46.1, 68, $margin);

            $bymd = floor((int)(date('Ymd') - date('Ymd', strtotime($data['BYMD']))) / 10000);
            $bymd .= "歳";
            $this->pdf_text($bymd, 51.4, 68, $margin);

            $this->pdf_text($data['COMPANY_NAME'], 56.7, 68, $margin);

            $this->pdf_text($data['BUMON_NAME'], 61.9, 68, $margin);

            $startDate = $this->convGtJDate(date('Y/m/d', strtotime($data['EXAMINEE_DATE_FROM'])));
            $endDate = $this->convGtJDate(date('Y/m/d', strtotime($data['EXAMINEE_DATE_TO'])));

            $str = $startDate . '～' . $endDate;
            $this->pdf_text($str, 67, 68, $margin);

            if ($data['IS_EXAMINE_PAPER'] == "0" || $data['IS_EXAMINE_PAPER'] == "2")
            {
                $this->pdf_text($data['EXAMINEE_AUTH_ID'], 78.1, 68, $margin);

                $str = (intval(date('Ymd', strtotime($data['BYMD2']))) + 
                            intval($data['PERSON_NO']) + intval($data['EXAMINEE_NENDO'])) * 2;
                //$str = date('Ymd', strtotime($data['BYMD2']));
                $this->pdf_text(strval($str), 83.2, 68, $margin);
            }
            else
            {
                $this->pdf_text('※問診票での受診のため記載しておりません。', 78.1, 68, $margin);
                $this->pdf_text('同上', 83.2, 68, $margin);
            }

            // 2ページ目
            $this->pdf->AddPage();
            if ($target[0] == "1" && $target[1] == "1")
            {
                $tplidx = $this->pdf->ImportPage(4);
            }
            else
            {
                $tplidx = $this->pdf->ImportPage(2);
            }
            $this->pdf->useTemplate($tplidx);

            $name = $data['NAME'] . '(' . $data['KNAME'] . ') 様';
            $this->pdf_text($name, 11, 10, $margin);
            $code = $data['EXAMINEE_AUTH_ID'] . ' p2';
            Barcode::fpdf($this->pdf, $black, $x, $y, $angle, $type, array('code'=>$code), $width, $height);

            // 3ページ目
            $this->pdf->AddPage();
            if ($target[0] == "1" && $target[1] == "1")
            {
                $tplidx = $this->pdf->ImportPage(5);
            }
            else
            {
                $tplidx = $this->pdf->ImportPage(3);
            }
            $this->pdf->useTemplate($tplidx);

            $this->pdf_text($name, 11, 10, $margin);
            $code = $data['EXAMINEE_AUTH_ID'] . ' p3';
            Barcode::fpdf($this->pdf, $black, $x, $y, $angle, $type, array('code'=>$code), $width, $height);

            // 4ページ目
            $this->pdf->AddPage();
            if ($target[0] == "1" && $target[1] == "1")
            {
                $tplidx = $this->pdf->ImportPage(6);
            }
            else
            {
                $tplidx = $this->pdf->ImportPage(4);
            }
            $this->pdf->useTemplate($tplidx);

            $this->pdf_text($name, 11, 10, $margin);
            $code = $data['EXAMINEE_AUTH_ID'] . ' p4';
            Barcode::fpdf($this->pdf, $black, $x, $y, $angle, $type, array('code'=>$code), $width, $height);
        }
    }

    private function pdf_output()
    {
        $ins = IniFile::getInstance();
        $ins->init();
        $printMode = $ins->getValue('printmode', 'MODE');

        if ($printMode == "1")
        {
            $this->pdf->Output('checkInfo.pdf', "D");
        }
        else if ($printMode == "2")
        {
            $this->pdf->Output('checkInfo.pdf', "I");
        }
        // PDF出力
        //$this->pdf->Output(mb_convert_encoding('受診案内文.pdf',"unicode","utf-8"), "D"); // ファイルに出力する場合
        //$this->pdf->Output('checkInfo.pdf', "I"); // ファイルに出力する場合
        //$this->pdf->Output('sample.pdf', "I"); // 画面に出力する場合

        // PDFクローズ
        $this->pdf->Close();
    }

    private function pdf_outputPerson($data, $dir_name)
    {
        $ins = IniFile::getInstance();
        $ins->init();
        $printMode = $ins->getValue('printmode', 'MODE');

        if ($printMode == "1")
        {
            $this->pdf->Output(mb_convert_encoding($dir_name . $data['BUMON_NAME'] . '(' . $data['NAME'] . ')' . '.pdf', 'SJIS', 'UTF-8'), "F");
//            $this->pdf->Output($dir_name . mb_convert_encoding($data['NAME'], 'UTF-8', 'ASCII,JIS,UTF-8,CP51932,SJIS-win') . '.pdf', "F");
//            $this->pdf->Output($dir_name . '受診案内文' . $data['NAME'] . '.pdf', "F");
        }
        else if ($printMode == "2")
        {
//            $this->pdf->Output('受診案内' . $data['NAME'] . '.pdf', "I");
            $this->pdf->Output(mb_convert_encoding($dir_name . $data['BUMON_NAME'] . '(' . $data['NAME'] . ')' . '.pdf', 'SJIS', 'UTF-8'), "F");
//            $this->pdf->Output($dir_name . mb_convert_encoding($data['NAME'], 'UTF-8', 'ASCII,JIS,UTF-8,CP51932,SJIS-win') . '.pdf', "F");
//            $this->pdf->Output($dir_name . '受診案内文' . $data['NAME'] . '.pdf', "F");
        }
        // PDF出力
        //$this->pdf->Output(mb_convert_encoding('受診案内文.pdf',"unicode","utf-8"), "D"); // ファイルに出力する場合
        //$this->pdf->Output('checkInfo.pdf', "I"); // ファイルに出力する場合
        //$this->pdf->Output('sample.pdf', "I"); // 画面に出力する場合

        // PDFクローズ
        $this->pdf->Close();
    }

    private function pdf_text($str, $row, $col, $margin)
    {
        $posRow = $row;
        $posCol = $col;
        $pattern = '/^(?:\xEF\xBD[\xA1-\xBF]|\xEF\xBE[\x80-\x9F]|[a-zA-Z0-9]|[0-9]|[ -\/:-@\[-`\{-\~]|\s)+$/D';

        $lf = "\n";
        for ($i=0; $i<mb_strlen($str); $i++)
        {
            $strChar = mb_substr($str, $i, 1, 'utf-8');
            if ($strChar == $lf)
            {
                $posRow += 5.6;
                $posCol = $col;
                $this->pdf->Ln();
            }
            else
            {
                $writeStr = mb_convert_encoding($strChar, "unicode", "utf-8");
                $this->pdf->Text($posCol, $posRow, $writeStr);
                if(preg_match($pattern, $strChar))
                {
                    $posCol += ($margin - 2);
                }
                else
                {
                    $posCol += $margin;
                }
            }
        }
        
        return $posRow;
    }

    private function setFontSize($size)
    {
        $this->pdf->SetFont('UniJIS_Mincho', '', $size);
        $this->pdf->SetTextColor(0,0,0);
    }

    private function convGtJDate($src)
    {
        list($year, $month, $day) = explode('/', $src);

        if (!@checkdate($month, $day, $year) || $year < 1869 || strlen($year) !== 4
                || strlen($month) > 2 || strlen($day) > 2) return false;

        try {
            //$dba = new DbAccessor();
            //$dba->initialize();

            // 
            $result = $this->dba->getData('SELECT NENGO_FROM,
                                     NENGO_STR
                                     FROM M_NENGO_INFO
                                     WHERE "' . $src . '" BETWEEN NENGO_FROM AND NENGO_TO'
                                   );

            $data = $this->dba->getFetchArray($result);

            $gengo = $data['NENGO_STR'];
            $nengoFromYear = date('Y', strtotime($data['NENGO_FROM']));
            $wayear = $year - ($nengoFromYear - 1);

            //$dba->close();
        } catch (Exception $e) { 
          echo $e->getMessage();
        }

        switch ($wayear)
        {
            case 1:
                $wadate = $gengo.'元年 '.ltrim($month, "0").'月 '.ltrim($day, "0").'日';
                break;

            default:
                $wadate = $gengo.sprintf("%02d", $wayear).'年 '.ltrim($month, "0").'月 '.ltrim($day, "0").'日';
        }

        return $wadate;
    }

    //フォルダ・ファイル削除用function
    //$dir：削除するフォルダ
    //$deleteRootToo：True -> フォルダも削除
    //               False -> フォルダ内のファイルのみ削除
    private function unlinkRecursive($dir, $deleteRootToo)
    {
        if(!$dh = @opendir($dir))
        {
            return;
        }
        while (false !== ($obj = readdir($dh)))
        {
            if($obj == '.' || $obj == '..')
            {
                continue;
            }

            if (!@unlink($dir . '/' . $obj))
            {
                unlinkRecursive($dir.'/'.$obj, true);
            }
       }

       closedir($dh);

       if ($deleteRootToo)
       {
           @rmdir($dir);
       }  
       return;
    }

    function getDispValue($data, $ePos)
    {
        return mb_strimwidth($data, 0, $ePos, '***', 'utf-8');
    }
}
?>