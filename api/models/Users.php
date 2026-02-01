<?php

namespace Models;


class Users extends AaModel
{
    public $ai;
    public $intid;
    public $firstname;
    public $email;
    public $password;
    public $phone;
    public $referralcode;
    public $globaltokenversion;
    public $verified;
    public $tierid;
    public $status;
    public $activekey;
    public $createdat;
    public $lastupdate;
    public $lastlogin;
    public $phonecode;

    const VERIFIED_NO = "1";
    const VERIFIED_YES = "2";

    const STATUS_VIRGIN = "1";
    const STATUS_REGISTERED = "2";
    const STATUS_INVESTED = "3";
    const STATUS_SUSPENDEDED = "4";
    const STATUS_TERMINATED = "5";
    const STATUS_DELETED = "6";

    //protected function active_key(){ return '1'; }  <<< we have these in the parent AaModel for active

	//protected function inactive_key(){ return '2'; }

}