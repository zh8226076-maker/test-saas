<?php

namespace Support\Auth;

class SessionGuard extends \Illuminate\Auth\SessionGuard
{
    protected function createRecaller($value)
    {
        return $this->getCookieJar()->make($this->getRecallerName(), $value, $this->getRememberDuration());
    }
}
