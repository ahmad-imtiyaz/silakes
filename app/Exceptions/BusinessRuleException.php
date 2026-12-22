<?php

namespace App\Exceptions;

use DomainException;

/**
 * Aturan bisnis dilanggar (mis. tempat tidur sudah terisi, RME sudah final).
 * Pesannya berbahasa Indonesia dan aman ditampilkan ke pengguna.
 */
class BusinessRuleException extends DomainException {}
