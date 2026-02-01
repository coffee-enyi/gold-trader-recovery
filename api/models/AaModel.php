<?php

namespace Models;


class AaModel extends \Phalcon\Mvc\Model
{

	const FUTURE_TIME = '2222-11-11 11:11:11';
	
	public function nowtime()
	{
		date_default_timezone_set("Africa/Lagos");
		
		return date('Y-m-d H:i:s');
	}
	
	public function je($val){ return json_encode($val); }
	 
	public function jd($val){ return json_decode($val, true); }

	public function active_key(){ return '1'; }

	public function inactive_key(){ return '2'; }
	
}