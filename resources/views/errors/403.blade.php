@extends('errors.layout')
@section('code', '403')
@section('title', 'Akses Dibatasi')
@section('message', $exception->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman ini. Pastikan Anda login menggunakan peran akun yang sesuai.')
