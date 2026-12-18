<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function dbt(string $table)
{
    return DB::table($table);
}
function cfg($key)
{
    return config('ecocity.'.$key);
}
function localdate($d, $format = 'd.m.Y H:i')
{
    return $d ? Carbon::parse($d, 'UTC')->setTimezone(cfg('zone'))->format($format) : '—';
}
function utcdate($d)
{
    return Carbon::parse($d, cfg('zone'))->utc();
}
function phoneclean($s)
{
    return preg_replace('/^[78](\d{10})$/', '+7$1', preg_replace('/[ +()\-]/', '', $s));
}
function telephone($s)
{
    return preg_replace('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', '+7 ($1) $2-$3-$4', $s);
}
function ensureEco($ok, $message, $key = 'action')
{
    if (! $ok) {
        throw ValidationException::withMessages([$key => $message]);
    }
}
function rowBy($table, $id, $lock = false)
{
    $q = dbt($table)->where('id', $id);

    return ($lock ? $q->lockForUpdate() : $q)->first() ?? abort(404);
}
function auditEco($action, $entity, $id, $before = [], $after = [])
{
    $encode = fn ($values) => json_encode(array_diff_key((array) $values, array_flip(['password', 'remember_token', 'digest', 'token', 'active_name', 'active_user', 'pending_email'])), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    dbt('audits')->insert(['actor_id' => auth()->id(), 'action' => $action, 'entity' => $entity, 'object_id' => $id, 'before_data' => $encode($before), 'after_data' => $encode($after), 'ip' => request()->ip()]);
}
function changeEco($table, $id, $values, $action = 'update')
{
    $old = rowBy($table, $id, true);
    dbt($table)->where('id', $id)->update($values);
    auditEco($action, $table, $id, array_intersect_key((array) $old, $values), $values);
}
function addEco($table, $values)
{
    $id = dbt($table)->insertGetId($values);
    auditEco('create', $table, $id, [], $values);

    return $id;
}
function tell($ids, $message)
{
    $rows = collect($ids)->unique()->map(fn ($id) => ['user_id' => $id, 'message' => $message])->all();
    if ($rows) {
        dbt('notices')->insert($rows);
    }
}
function nameMap($table)
{
    return dbt($table)->orderBy('name')->pluck('name', 'id')->all();
}
function periodEco($query, $column)
{
    if (request('from')) {
        $query->where($column, '>=', utcdate(request('from')));
    }if (request('to')) {
        $query->where($column, '<', utcdate(request('to'))->addDay());
    }

    return $query;
}
function csvEco($name, $headers, $rows)
{
    return response()->streamDownload(function () use ($headers, $rows) {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ';', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($v) => preg_match('/^[=+@\-\t\r]/', (string) $v) ? "'".$v : $v, $row), ';', '"', '');
        }fclose($out);
    }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
}
