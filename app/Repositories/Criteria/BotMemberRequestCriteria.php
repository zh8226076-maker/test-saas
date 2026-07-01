<?php

namespace App\Repositories\Criteria;

use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Contracts\RepositoryInterface;

/**
 * 單一關鍵字（無 field:value 格式）時強制用 OR，
 * 讓 platform_user_id / name / display_name 任一符合即可回傳。
 * 多欄位 field:value 格式（如 tags.id:5;platform_user_id:U769...）仍保留原始 searchJoin 行為。
 */
class BotMemberRequestCriteria extends RequestCriteria
{
    public function apply($model, RepositoryInterface $repository)
    {
        $search = $this->request->get(
            config('repository.criteria.params.search', 'search')
        );

        if ($search && !str_contains((string) $search, ':')) {
            $this->request->merge(['searchJoin' => 'or']);
        }

        return parent::apply($model, $repository);
    }
}
