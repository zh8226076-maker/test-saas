<?php

namespace App\Services;

class SettingService extends Service
{
    /**
     *
     *
     * @return void
     */
    public function __construct()
    {
        setting()->setExtraColumns(['group' => null]);
    }

    /**
     * group
     *
     * @param  mixed $groupName
     * @return $this
     */
    public function group($groupName)
    {
        setting()->setExtraColumns(['group' => $groupName]);

        return $this;
    }

    /**
     * all
     *
     * @return array
     */
    public function all()
    {
        return setting()->all();
    }

    /**
     * get
     *
     * @param  mixed $key
     * @param  mixed $default
     * @return mixed
     */
    public function get($key, $default = null)
    {
        return setting()->get($key, $default);
    }

    /**
     * set
     *
     * @param  mixed $key
     * @param  mixed $value
     * @return array
     */
    public function set($key, $value = null)
    {
        setting()->set($key, $value);

        setting()->save();

        return setting()->all();
    }
}
