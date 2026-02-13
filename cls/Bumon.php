<?php

include_once('DbAccessor.php');

class Bumon
{
    private static $instance = null;
    private static $result = null;

    private function __construct()
    {
    }

    public static function getInstance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new self;
        }

        return self::$instance;
    }


    function __destruct()
    {
        
    }

    public static function init()
    {
        if (is_null(self::$result))
        {
            self::$result = self::getBumon();
        }
    }

    public static function getBumonList($compnayCd)
    {
        if (isset($compnayCd) && strlen($compnayCd) > 0)
        {
            if (isset(self::$result[$compnayCd]))
            {
                return self::$result[$compnayCd];
            }
            else
            {
                return array();
            }
        }
        else
        {
            $retResult = array();
            foreach (self::$result as &$data)
            {
                foreach ($data as &$subData)
                {
                    array_push($retResult, $subData);
                }
            }

            return $retResult;
        }
    }

    public static function setCompnayList()
    {
        return self::$result = getBumon();
    }

    private static function getBumon()
    {
        $retResult = array();

        try { 
            $dba = new DbAccessor();
            $dba->initialize();

            $result = $dba->getData('SELECT T1.COMPANY_CD,
                                            T1.BUMON_CD,
                                            T1.BUMON_NAME,
                                            T1.BUMON_KNAME,
                                            T1.YUBIN,
                                            T1.ADDRESS,
                                            T1.TEL,
                                            T2.COMPANY_NAME,
                                            T1.UPDATE_DATE,
                                            T1.UPDATE_ID
                                     FROM M_BUMON T1 INNER JOIN
                                          M_COMPANY T2 ON
                                          T1.COMPANY_CD = T2.COMPANY_CD
                                     ORDER BY T1.COMPANY_CD, T1.BUMON_CD'
                                   );

            while ($data = $dba->getFetchArray($result))
            {
                if (array_key_exists($data[COMPANY_CD], $retResult))
                {
                    $list = $retResult[$data[COMPANY_CD]];
                    array_push($list, $data);
                }
                else
                {
                    $list = array();
                    array_push($list, $data);
                }
                $retResult[$data[COMPANY_CD]] = $list;
            }

            $dba->close();
            return $retResult;
        }
        catch (Exception $e)
        {
            $dba->close();
            return $retResult;
        }
    }
}
?>
