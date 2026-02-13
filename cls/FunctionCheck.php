<?php

include_once('DbAccessor.php');

session_start();

class FunctionCheck
{
    public function __construct()
    {
        
    }

    function __destruct()
    {
        
    }

    function check($func_cd)
    {
        if ((isset($_SESSION['PHP_AUTH_USER']) && strlen($_SESSION['PHP_AUTH_USER']) > 0)
                && (isset($func_cd) && strlen($func_cd) > 0))
        {
            try { 
                $dba = new DbAccessor();
                $dba->initialize();

                $result = $dba->getData('SELECT COUNT(*)
                                         FROM AUTH_INFO T1 INNER JOIN
                                              M_AUTH_FUNCTION_GROUP T2 ON
                                                T1.AUTH_GROUP_CD = T2.AUTH_GROUP_CD
                                         WHERE T1.AUTH_ID = "' . $_SESSION['PHP_AUTH_USER'] . '"
                                                   AND T2.AUTH_FUNCTION = 1
                                                   AND T2.AUTH_FUNCTION_CD = "' . $func_cd . '"');

                $data = $dba->getFetchArray($result);

                return $data[0];
            } catch (Exception $e) {
                return 0;
            }
        }
        else
        {
            return -1;
        }
    }

    function getFunctionList()
    {
        try { 
            $dba = new DbAccessor();
            $dba->initialize();

            $result = $dba->getData('SELECT T2.AUTH_FUNCTION_CD
                                     FROM AUTH_INFO T1 INNER JOIN
                                          M_AUTH_FUNCTION_GROUP T2 ON
                                            T1.AUTH_GROUP_CD = T2.AUTH_GROUP_CD
                                     WHERE T1.AUTH_ID = "' . $_SESSION['PHP_AUTH_USER'] . '"
                                               AND T2.AUTH_FUNCTION = 1');

            while ($data = $dba->getFetchArray($result))
            {
                $fList[] = $data['AUTH_FUNCTION_CD'];
            }

            return $fList;
        } catch (Exception $e) {
            return null;
        }
    }
}
?>
