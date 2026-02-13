<?php

    extract($_REQUEST);

    include_once('cls/MessageInfo.php');
    include_once('cls/FunctionCheck.php');

    $ins = MessageInfo::getInstance();
    $ins->init();
    $gblMsg = $ins->getSectionValue('global_message');
    $errMsg = $ins->getSectionValue('error_message');

    $errStr = "";
    $clsAuth = new FunctionCheck();
    $funcChk = $clsAuth->check("0000");
    // ログインなし
    if ($funcChk < 0)
    {
        $errStr = $errMsg['ERR_AUTH_LOGIN'];
    }
?>
<!DOCTYPE html>
 <head>
  <meta http-equiv="content-type" content="text/html;charset=utf-8">
  <title><?php echo $gblMsg['TITLE']; ?></title>
  <link rel="stylesheet" type="text/css" href="css/scheck_base.css">
  <link rel="icon" href="./favicon.ico">
  <script type="text/javascript">
  <!--
<?php
    if (strlen($errStr) > 0)
    {
        echo 'alert("' . $errStr . '");';
        echo 'top.location.href = "index.php";';
    }
?>
  //-->
  </script>
 </head>
 <div style="width: 100%; height: 120px;">
<?php
    if (strlen($errStr) == 0)
    {
        echo '<iframe src="examinee_head.php" name="frame1" width="100%" style="height: 100%; border: 0;"></iframe>';
    }
?>
 </div>
 <div style="width: 100%; height: calc( 100vh - 120px );">
<?php
    if (strlen($errStr) == 0)
    {
        echo '<iframe src="examinee_list.php" name="frame2" width="100%" style="display: block; height: calc( 100% - 2px ); border: 0; border-top: solid 2px #333;"></iframe>';
    }
?>
 </div>
 <script>
 </script>
</html>
