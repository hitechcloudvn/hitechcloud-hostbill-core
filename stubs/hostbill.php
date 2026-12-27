<?php

/**
 * Minimal stand-ins for the HostBill classes this code touches, for unit tests and PHPStan.
 * Written from the public module conventions (properties and methods modules use); never
 * loaded inside HostBill, whose own classes always win.
 */

if (!defined('APPDIR_MODULES')) {
    define('APPDIR_MODULES', sys_get_temp_dir() . '/hostbill-modules/');
}

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

if (!class_exists('Module')) {
    abstract class Module
    {
        public const INFO_HAVEADMIN = 'haveadmin';
        public const INFO_HAVEUSER = 'haveuser';
        public const INFO_HAVETPL = 'havetpl';
        public const INFO_HAVECRON = 'havecron';
        public const INFO_ISOBSERVER = 'isobserver';
        public const INFO_EXTRAS_MENU = 'extras_menu';
        public const INFO_HAVEAPI = 'haveapi';

        /** @var array<string, mixed> */
        protected $info = [];
        /** @var array<string, array<string, mixed>> */
        protected $configuration = [];
        /** @var string */
        protected $version = '';
        /** @var string */
        protected $modname = '';
        /** @var string */
        protected $description = '';
        /** @var \PDO|null */
        protected $db = null;
        /** @var list<string> */
        public $hbErrors = [];
        /** @var list<string> */
        public $hbInfo = [];

        /** @param mixed $id */
        public function __construct($id = false)
        {
        }

        /** @param string $error */
        protected function addError($error)
        {
            $this->hbErrors[] = (string) $error;
        }

        /** @param string $info */
        protected function addInfo($info)
        {
            $this->hbInfo[] = (string) $info;
        }

        /** @return list<string> */
        public function getLastError()
        {
            return $this->hbErrors;
        }

        /** @param array<string, mixed> $values */
        public function setTestConfiguration(array $values): void
        {
            foreach ($values as $k => $v) {
                $this->configuration[$k]['value'] = $v;
            }
        }
    }
}

if (!class_exists('HostingModule')) {
    abstract class HostingModule extends Module
    {
        public const CONNECTION_FIELD_USERNAME = 'username';
        public const CONNECTION_FIELD_PASSWORD = 'password';
        public const CONNECTION_FIELD_TEXTAREA = 'hash';
        public const CONNECTION_FIELD_CHECKBOX = 'ssl';
        public const CONNECTION_FIELD_HOSTNAME = 'hostname';
        public const CONNECTION_FIELD_IPADDRESS = 'ip';
        public const CONNECTION_FIELD_MAXACCOUNTS = 'maxaccounts';
        public const CONNECTION_FIELD_STATUSURL = 'status_url';
        public const CONNECTION_FIELD_INPUT1 = 'field1';
        public const CONNECTION_FIELD_INPUT2 = 'field2';

        /** @var array<string, mixed> */
        protected $account_details = [];
        /** @var array<string, mixed> */
        protected $account_config = [];
        /** @var array<string, array<string, mixed>> */
        protected $options = [];
        /** @var array<string, array<string, mixed>> */
        protected $details = [];
        /** @var array<string, mixed> */
        protected $serverFields = [];
        /** @var array<string, string> */
        protected $serverFieldsDescription = [];
        /** @var bool */
        protected $connected = false;

        /** @param array<string, mixed> $data */
        public function setAccount($data)
        {
            $this->account_details = $data;
        }

        /** @param array<string, mixed> $config */
        public function setAccountConfig($config)
        {
            $this->account_config = $config;
        }

        /** @param array<string, mixed> $values */
        public function setTestOptions(array $values): void
        {
            foreach ($values as $k => $v) {
                $this->options[$k]['value'] = $v;
            }
        }

        /** @param array<string, mixed> $values */
        public function setTestDetails(array $values): void
        {
            foreach ($values as $k => $v) {
                $this->details[$k]['value'] = $v;
            }
        }
    }
}

if (!class_exists('DomainModule')) {
    abstract class DomainModule extends Module
    {
        public const CMD_REGISTER = 'Register';
        public const CMD_TRANSFER = 'Transfer';
        public const CMD_RENEW = 'Renew';
        public const CMD_DNS = 'DNSmanagement';
        public const CMD_EPP = 'EppCode';

        /** @var string|null */
        protected $name = null;
        /** @var int|null */
        protected $period = null;
        /** @var array<string, mixed> */
        protected $options = [];
        /** @var int|false */
        protected $domain_id = false;
        /** @var array<string, mixed> */
        protected $domain_contacts = [];
        /** @var array<string, mixed> */
        protected $client_data = [];
        /** @var list<string> */
        protected $commands = [];
        /** @var list<string> */
        protected $clientCommands = [];
        /** @var string */
        public $hbStatus = '';
        /** @var int */
        public $hbPeriods = 0;

        abstract public function Register();

        abstract public function Transfer();

        abstract public function Renew();

        /** @param string|null $status */
        protected function addDomain($status = null)
        {
            $this->hbStatus = (string) $status;

            return true;
        }

        protected function addPeriod()
        {
            $this->hbPeriods++;
        }

        /** @param array<string, mixed> $state */
        public function setTestState(array $state): void
        {
            foreach ($state as $k => $v) {
                $this->{$k} = $v;
            }
        }
    }
}

if (!class_exists('OtherModule')) {
    abstract class OtherModule extends Module
    {
    }
}

if (!class_exists('HBController')) {
    class HBController
    {
        /** @var mixed */
        public $template;
    }
}

if (!class_exists('HBRegistry')) {
    class HBRegistry
    {
        /** @var \PDO|null */
        public static $pdo = null;

        public static function db(): ?\PDO
        {
            return self::$pdo;
        }
    }
}

if (!class_exists('HBLoader')) {
    class HBLoader
    {
        /** @return mixed */
        public static function LoadModel(string $name)
        {
            throw new \RuntimeException('HBLoader is not available outside HostBill');
        }
    }
}

if (!class_exists('Utilities')) {
    class Utilities
    {
        public static function encrypt(string $value): string
        {
            return 'hbenc:' . base64_encode(strrev($value));
        }

        public static function decrypt(string $value): string
        {
            return str_starts_with($value, 'hbenc:') ? strrev((string) base64_decode(substr($value, 6))) : '';
        }
    }
}
