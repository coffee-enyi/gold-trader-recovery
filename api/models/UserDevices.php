<?php

namespace Models;


class UserDevices extends AaModel
{
	public $ai; 
	public $userfk;
	public $status;	
	public $deviceid;
	public $pushtoken;
	public $tokenversion;
	public $lastlogin;	
	public $createdat;
	public $updatedat;

	const STATUS_ACTIVE = "1";
	const STATUS_SUSPENDED = "2";
	const STATUS_SIGNEDOUT = "3";
	const STATUS_BLACKLISTED = "4";
}