<?php

class FShop
{
	public const VERSION = '3.2.0';
	public const NAME = 'PrinceX';

	public static function version(): string
	{
		return self::VERSION;
	}

	public static function fullName(): string
	{
		return self::NAME . ' ' . self::VERSION;
	}
}
