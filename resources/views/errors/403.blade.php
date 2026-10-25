@extends('errors.layout')
@section('code', '403')
@section('title', 'You do not have access to this page')
@section('message', $exception->getMessage() ?: 'Your account does not have permission to do this. If you think this is a mistake, contact an administrator.')
