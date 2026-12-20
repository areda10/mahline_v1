<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'MAHLINE') — MAHLINE</title>

    <style>
        :root {
            font-family: Arial, sans-serif;
            color: #202b36;
            background: #f4f6f8;
        }

        * { box-sizing: border-box; }
        body { margin: 0; }
        a { color: #176b57; text-decoration: none; }
        a:hover { text-decoration: underline; }

        .topbar {
            position: relative;
            background: #153d34;
            color: #fff;
            padding: 16px 24px;
        }

        .topbar a { color: #fff; }
        .topbar .brand{padding-right:54px}
        .brand { font-size: 22px; font-weight: bold; }
        .container { max-width: 1200px; margin: 28px auto; padding: 0 20px; }
        .nav { display: flex; flex-wrap: wrap; gap: 18px; margin-top: 12px; }
        .card { background: #fff; border: 1px solid #e0e6e9; border-radius: 10px; padding: 22px; margin-bottom: 20px; }
        .page-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 27px; }
        h2 { font-size: 19px; }
        .muted { color: #65737e; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .button { display: inline-block; border: 0; border-radius: 6px; padding: 10px 14px; background: #176b57; color: white; cursor: pointer; font-size: 14px; }
        .button:hover { background: #105342; text-decoration: none; }
        .button-secondary { background: #e8efec; color: #153d34; }
        .button-danger { background: #a52c36; color: #fff; }
        .button-small { padding: 7px 10px; }
        .field { margin-bottom: 17px; }
        label { display: block; font-weight: 600; margin-bottom: 7px; }
        input[type=text], input[type=number], textarea, select {
            display: block; width: 100%; padding: 10px;
            border: 1px solid #bdc8ce; border-radius: 6px;
            background: white; font: inherit;
        }
        textarea { min-height: 100px; resize: vertical; }
        select[multiple] { min-height: 150px; }
        .check { display: flex; gap: 8px; align-items: center; }
        .check label { margin: 0; }
        .error { color: #a52c36; margin-top: 5px; font-size: 14px; }
        .alert { border-radius: 6px; padding: 12px 16px; margin-bottom: 16px; }
        .alert-success { background: #e4f5eb; color: #14532d; }
        .alert-error { background: #fff0f0; color: #9b1c1c; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #e5eaed; vertical-align: top; }
        html[dir="rtl"] th, html[dir="rtl"] td { text-align: right; }
        th { background: #f7f9fa; font-size: 13px; }
        .badge { display: inline-block; border-radius: 20px; padding: 4px 9px; background: #e8efec; font-size: 12px; }
        .badge-inactive { background: #fbe8e8; color: #8b2020; }
        .empty { text-align: center; padding: 28px; color: #65737e; }
        .pagination { margin-top: 18px; }
        .inline-form { display: inline; }
        .footer { padding: 24px; color: #65737e; text-align: center; font-size: 13px; }
        .profile-nav-link { display: inline-flex; align-items: center; gap: 7px; }
        .profile-nav-avatar { width: 28px; height: 28px; border-radius: 50%; object-fit: cover; vertical-align: middle; }
        .profile-nav-placeholder { display: inline-flex; width: 28px; height: 28px; align-items: center; justify-content: center; border-radius: 50%; background: #e4eee8; color: #153d34; font-weight: 700; }

        @media (max-width: 650px) {
            .container { padding: 0 12px; margin-top: 18px; }
            .card { padding: 15px; }
            th, td { padding: 9px; }
        }
    </style>
    <style>

        html { overflow-x: hidden; }
        body { min-width: 320px; }
        .topbar { padding: 16px clamp(12px, 3vw, 24px); }
        .container { width: min(100%, 1200px); }
        .nav { align-items: center; row-gap: 10px; }
        .nav a, .nav button { min-height: 38px; display: inline-flex; align-items: center; }
        .table-wrap { max-width: 100%; -webkit-overflow-scrolling: touch; }
        .table-wrap table { min-width: 620px; }
        img, video { max-width: 100%; }
        input, select, textarea, button { max-width: 100%; }
        @media (max-width: 768px) {
            .card > table {
                display: block;
                width: 100%;
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .card > table th, .card > table td { white-space: normal; }

            .topbar { padding: 14px 12px; }
            .brand { font-size: 20px; }
            .nav { gap: 8px 12px; }
            .container { width: 100%; margin: 18px auto; padding: 0 12px; }
            .page-header { align-items: flex-start; }
            .page-header h1, h1 { font-size: clamp(21px, 5vw, 26px); }
            .card { padding: 15px; overflow-wrap: anywhere; }
            .actions { gap: 8px; }
            .button { min-height: 42px; padding: 10px 12px; }
            .table-wrap { margin-inline: -2px; }
            th, td { padding: 9px; }
        }
        @media (max-width: 480px) {
            .topbar .nav { display: flex; flex-wrap: wrap; }
            .nav a { font-size: 13px; }
            .container { padding-inline: 10px; }
            .card { padding: 12px; border-radius: 8px; }
            .page-header { gap: 10px; }
            .actions > * { max-width: 100%; }
            .pagination nav { flex-wrap: wrap; gap: 8px; }
            .footer { padding: 18px 12px; }
        }

    </style>

    <style>
        /* Responsive form controls for layouts without the global Vite stylesheet. */
        form, fieldset, .field, .form-field, .form-grid, .form-row { min-width: 0; max-width: 100%; }
        input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
        select, textarea { box-sizing: border-box; width: 100%; max-width: 100%; min-width: 0; }
        input:not([type="checkbox"]):not([type="radio"]), select, textarea { min-height: 42px; }
        textarea { min-height: 110px; resize: vertical; }
        input[type="checkbox"], input[type="radio"] { width: 18px; height: 18px; flex: 0 0 auto; accent-color: #176b57; }
        input[type="file"] { display: block; max-width: 100%; min-height: auto; padding: 8px; }
        .form-grid, .form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        @media (max-width: 640px) {
            .form-grid, .form-row { grid-template-columns: minmax(0, 1fr); gap: 12px; }
            input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
            select, textarea { min-height: 46px; font-size: 16px; }
            input[type="checkbox"], input[type="radio"] { width: 20px; height: 20px; }
            .form-actions, .form-buttons { display: flex; flex-wrap: wrap; gap: 8px; }
            .form-actions button, .form-buttons button { min-height: 44px; }
        }
        @media (max-width: 380px) {
            input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
            select, textarea { padding-inline: 10px; }
        }
    </style>
    <style>
        /* Keep the role navigation usable on narrow screens without hiding destinations. */
        @media (max-width: 768px) {
            .topbar .nav {
                display: flex;
                flex-wrap: nowrap;
                width: 100%;
                max-width: 100%;
                overflow-x: auto;
                overflow-y: hidden;
                gap: 8px 12px;
                padding: 4px 0 8px;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
            }
            .topbar .nav > a,
            .topbar .nav > form,
            .topbar .nav > form button {
                flex: 0 0 auto;
                white-space: nowrap;
            }
            .topbar .nav > a,
            .topbar .nav > form button {
                min-height: 42px;
            }
        }
        @media (max-width: 420px) {
            .topbar .nav { gap: 6px 9px; }
            .topbar .nav > a { font-size: 13px; }
        }
    </style>
    
    <style>
      /* Navigation role alignée sur le modèle Root : menus regroupés et actions de compte à droite. */
      .role-header{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
      .role-header-brand{font-size:22px;font-weight:800;white-space:nowrap}
      html[dir=rtl] body{direction:rtl;text-align:start}
      html[dir=rtl] .role-menu-dropdown{left:auto;right:0}
      html[dir=rtl] .role-menu-group>summary:after{margin-left:0;margin-right:8px}
      .role-header-actions{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin-left:auto}
      .header-cooperative-context{display:flex;align-items:center;gap:6px;max-width:min(420px,42vw)}
      .header-cooperative-context select{width:auto;min-width:150px;max-width:250px;min-height:38px;padding:6px 9px;border:1px solid rgba(255,255,255,.45);border-radius:7px;background:#fff;color:#173d34;font:inherit;font-size:12px}
      .header-cooperative-context button{min-height:38px;padding:6px 10px;border:1px solid rgba(255,255,255,.45);border-radius:7px;background:#e8f5ee;color:#174638;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
      .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
      .role-logout{min-height:42px;padding:8px 13px;border:1px solid rgba(255,255,255,.55);border-radius:8px;background:transparent;color:#fff;font:inherit;cursor:pointer}
      .role-logout:hover{background:rgba(255,255,255,.12)}
      .role-menu{display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap;margin-top:12px}
      .role-menu-home,.role-menu-group>summary{display:inline-flex;align-items:center;min-height:40px;padding:8px 11px;border-radius:7px;color:#fff;cursor:pointer;list-style:none;white-space:nowrap}
      .role-menu-group>summary::-webkit-details-marker{display:none}
      .role-menu-group>summary:after{content:'⌄';margin-left:8px;font-size:12px;opacity:.8}
      .role-menu-home:hover,.role-menu-group>summary:hover,.role-menu-group[open]>summary{background:rgba(255,255,255,.13);text-decoration:none}
      .role-menu-group{position:relative}
      .role-menu-dropdown{position:absolute;z-index:100;top:calc(100% + 5px);left:0;display:grid;min-width:210px;max-width:calc(100vw - 24px);padding:7px;background:#fff;border:1px solid #dce5e0;border-radius:9px;box-shadow:0 12px 28px rgba(0,0,0,.2)}
      .role-menu-dropdown a{display:flex;align-items:center;min-height:40px;padding:9px 11px;border-radius:6px;color:#173d34!important;white-space:normal}
      .role-menu-dropdown a:hover,.role-menu-dropdown a:focus-visible{background:#edf5f1;text-decoration:none}
      @media(max-width:768px){.role-header{align-items:flex-start}.role-header-actions{margin-left:auto}.role-menu{flex-wrap:nowrap;overflow-x:auto;overflow-y:visible;padding:3px 0 8px;scrollbar-width:thin;-webkit-overflow-scrolling:touch}.role-menu-group{flex:0 0 auto}.role-menu-dropdown{max-width:calc(100vw - 24px)}}
      @media(max-width:520px){.header-cooperative-context{order:3;flex:1 0 100%;max-width:100%}.header-cooperative-context select{flex:1;min-width:0;max-width:none}.role-header-brand{font-size:20px}.role-header-actions{gap:7px}.role-logout{min-height:44px;padding:7px 10px;font-size:13px}.role-menu{gap:5px}.role-menu-home,.role-menu-group>summary{font-size:13px;padding:7px 9px}.role-menu-group[open] .role-menu-dropdown{position:static;margin:3px 0 8px;width:min(100%,320px);box-shadow:none}}
    </style>

    <style>
      /* Ndùgu-inspired cooperative workspace, scoped to cooperative_admin only. */
      body.cooperative-admin-theme{background:#f3f6f5;color:#172b27}
      body.cooperative-admin-theme .topbar{background:#123f35;padding:18px clamp(14px,2vw,26px)}
      body.cooperative-admin-theme .role-header{max-width:1440px;margin:0 auto}
      body.cooperative-admin-theme .role-menu{max-width:1440px;margin:16px auto 0;gap:8px}
      body.cooperative-admin-theme .role-menu-home,
      body.cooperative-admin-theme .role-menu-group>summary{border-radius:9px;font-weight:600}
      body.cooperative-admin-theme .role-menu-home:hover,
      body.cooperative-admin-theme .role-menu-group>summary:hover,
      body.cooperative-admin-theme .role-menu-group[open]>summary{background:#236354}
      body.cooperative-admin-theme .container{max-width:1440px;margin:30px auto;padding:0 clamp(14px,2vw,26px)}
      body.cooperative-admin-theme .card{border:1px solid #e1eae6;border-radius:14px;box-shadow:0 4px 18px rgba(20,55,45,.045);padding:22px}
      body.cooperative-admin-theme .button{background:#176b57;border-radius:9px;font-weight:600}
      body.cooperative-admin-theme .button-secondary{background:#e7f0ec;color:#174638}
      body.cooperative-admin-theme .dashboard-card strong{color:#174638}
      body.cooperative-admin-theme .footer{max-width:1440px;margin:auto}
      @media(max-width:768px){body.cooperative-admin-theme .container{margin:18px auto;padding:0 12px}body.cooperative-admin-theme .card{padding:16px;border-radius:11px}}
    </style>
    <style>
      /* Ndùgu-inspired application shell, strictly scoped to cooperative_admin. */
      body.cooperative-admin-theme{background:#f7f9fb;color:#17212b;min-height:100vh}
      body.cooperative-admin-theme .topbar{position:static;background:transparent;color:#17212b;padding:0}
      body.cooperative-admin-theme .role-header{position:fixed;z-index:120;top:0;left:224px;right:0;height:64px;display:flex;align-items:center;justify-content:flex-end;padding:0 24px;background:#fff;border-bottom:1px solid #e8edf0;box-shadow:0 1px 3px rgba(15,23,42,.03)}
      body.cooperative-admin-theme .role-header-brand{display:none}
      body.cooperative-admin-theme .role-header-actions{margin-left:auto}
      body.cooperative-admin-theme .role-header-actions a{color:#334155}
      body.cooperative-admin-theme .role-logout{color:#176b57;border-color:#cfe5da;background:#f1faf5}
      body.cooperative-admin-theme .role-logout:hover{background:#e3f4eb}
      body.cooperative-admin-theme .role-menu{margin:0}
      body.cooperative-admin-theme .cooperative-sidebar{position:fixed;z-index:130;left:0;top:0;bottom:0;width:224px;max-width:224px;display:flex;flex-direction:column;align-items:stretch;gap:5px;overflow-y:auto;overflow-x:visible;padding:18px 12px 24px;background:#fff;border-right:1px solid #e8edf0}
      body.cooperative-admin-theme .cooperative-sidebar:before{content:'';display:block;flex:0 0 64px;height:64px;margin:0 0 8px;background:#fff url('{{ asset('images/branding/mahline-logo.webp') }}') center / 190px auto no-repeat;border-radius:7px}
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-home,
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-group>summary{display:flex;width:100%;min-height:43px;align-items:center;padding:10px 12px;border-radius:9px;color:#36434d;font-size:14px;font-weight:600;white-space:normal}
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-home:before{content:'▦';margin-right:11px;color:#64748b;font-size:17px}
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-home:hover,
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-group>summary:hover,
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-group[open]>summary{background:#eaf8f0;color:#14804a;text-decoration:none}
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-group{position:static;flex:0 0 auto}
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-group>summary:after{margin-left:auto}
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-dropdown{position:static;display:grid;min-width:0;max-width:none;margin:2px 0 7px 12px;padding:2px 0 2px 12px;border:0;border-left:2px solid #e4eee8;border-radius:0;box-shadow:none;background:transparent}
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-dropdown a{min-height:36px;padding:8px 10px;color:#53616b!important;font-size:13px}
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-dropdown a:hover,
      body.cooperative-admin-theme .cooperative-sidebar .role-menu-dropdown a:focus-visible{background:#f0f8f3;color:#147a46!important}
      body.cooperative-admin-theme .container{width:calc(100% - 224px);max-width:1440px;margin:0 0 0 224px;padding:92px 28px 28px}
      body.cooperative-admin-theme .card{border:1px solid #e8edf0;border-radius:13px;box-shadow:0 2px 9px rgba(15,23,42,.035);background:#fff;padding:21px}
      body.cooperative-admin-theme .button{background:#16a34a;border-radius:8px;font-weight:600}
      body.cooperative-admin-theme .button:hover{background:#15803d}
      body.cooperative-admin-theme .button-secondary{background:#eef7f1;color:#176b42}
      body.cooperative-admin-theme .dashboard-card strong{color:#176b42}
      body.cooperative-admin-theme input,body.cooperative-admin-theme select,body.cooperative-admin-theme textarea{border-color:#dce4e8;border-radius:8px}
      body.cooperative-admin-theme th{background:#f6f8fa;color:#46545e}
      body.cooperative-admin-theme .footer{width:calc(100% - 224px);margin:0 0 0 224px;padding:18px 28px}
      @media(max-width:768px){
        body.cooperative-admin-theme .role-header{left:0;height:60px;padding:0 12px}
        body.cooperative-admin-theme .cooperative-sidebar{top:60px;width:100%;max-width:none;height:auto;bottom:auto;max-height:48vh;padding:8px 10px;border-right:0;border-bottom:1px solid #e8edf0}
        body.cooperative-admin-theme .cooperative-sidebar:before{display:none}
        body.cooperative-admin-theme .cooperative-sidebar .role-menu-dropdown{max-width:100%}
        body.cooperative-admin-theme .container{width:100%;margin:0;padding:calc(60px + min(48vh, 250px) + 16px) 12px 22px}
        body.cooperative-admin-theme .footer{width:100%;margin:0;padding:16px}
      }
    </style>

    <style>
      /* Alokop-inspired executive workspace, scoped exclusively to super_admin. */
      body.super-admin-theme{min-height:100vh;background:#f2f5fa;color:#172338}
      body.super-admin-theme .topbar{position:static;background:transparent;color:#172338;padding:0}
      body.super-admin-theme .role-header{position:fixed;z-index:150;top:0;left:0;right:0;height:64px;display:flex;align-items:center;justify-content:flex-end;padding:0 22px;background:rgba(255,255,255,.97);border:1px solid #e7ebf2;border-radius:0 0 15px 15px;box-shadow:0 4px 18px rgba(20,35,60,.06)}
      body.super-admin-theme .role-header-brand{position:absolute;left:22px;display:flex;align-items:center;color:#1e293b;font-size:18px;font-weight:800}
      body.super-admin-theme .role-header-brand a{color:inherit}
      body.super-admin-theme .role-header-actions{margin-left:auto;display:flex;align-items:center;gap:12px}
      body.super-admin-theme .role-header-actions a{color:#334155}
      body.super-admin-theme .role-logout{min-height:38px;padding:7px 12px;border:1px solid #e0e6ef;border-radius:9px;background:#f8fafc;color:#344256}
      body.super-admin-theme .role-logout:hover{background:#edf2f8}
      body.cooperative-admin-theme .super-admin-account{position:relative}
      body.cooperative-admin-theme .super-admin-account>summary{display:flex;align-items:center;gap:9px;list-style:none;cursor:pointer;padding:5px 9px;border:1px solid #e3ebe7;border-radius:24px;background:#fff;color:#24352f}
      body.cooperative-admin-theme .super-admin-account>summary::-webkit-details-marker{display:none}
      body.cooperative-admin-theme .super-admin-account>summary img,body.cooperative-admin-theme .super-admin-account-avatar{width:36px;height:36px;flex:0 0 36px;border-radius:50%;object-fit:cover}
      body.cooperative-admin-theme .super-admin-account-avatar{display:grid;place-items:center;background:#eaf8f0;color:#16834b;font-weight:800}
      body.cooperative-admin-theme .super-admin-account-name{display:flex;flex-direction:column;align-items:flex-start;line-height:1.25}
      body.cooperative-admin-theme .super-admin-account-name strong{font-size:12px}
      body.cooperative-admin-theme .super-admin-account-name small{font-size:10px;color:#75847d}
      body.cooperative-admin-theme .super-admin-account-menu{position:absolute;z-index:220;right:0;top:calc(100% + 9px);display:grid;min-width:190px;padding:7px;background:#fff;border:1px solid #e1eae6;border-radius:12px;box-shadow:0 14px 34px rgba(20,55,45,.14)}
      body.cooperative-admin-theme .super-admin-account-menu a,body.cooperative-admin-theme .super-admin-account-menu button{display:flex;width:100%;align-items:center;min-height:40px;padding:9px 11px;border:0;border-radius:8px;background:transparent;color:#293b34;text-align:left;font:inherit;font-size:13px;cursor:pointer}
      body.cooperative-admin-theme .super-admin-account-menu a:hover,body.cooperative-admin-theme .super-admin-account-menu button:hover{background:#eff8f2;text-decoration:none}
      body.cooperative-admin-theme .super-admin-account-menu form{margin:0}
      body.cooperative-admin-theme .super-admin-account-menu .account-logout{color:#a12e3a}
      body.super-admin-theme .super-admin-account{position:relative}
      body.super-admin-theme .super-admin-account>summary{display:flex;align-items:center;gap:9px;list-style:none;cursor:pointer;padding:5px 9px;border:1px solid #e6eaf1;border-radius:24px;background:#fff;color:#243247}
      body.super-admin-theme .super-admin-account>summary::-webkit-details-marker{display:none}
      body.super-admin-theme .super-admin-account>summary img,body.super-admin-theme .super-admin-account-avatar{width:36px;height:36px;flex:0 0 36px;border-radius:50%;object-fit:cover}
      body.super-admin-theme .super-admin-account-avatar{display:grid;place-items:center;background:#e9eefb;color:#3454b4;font-weight:800}
      body.super-admin-theme .super-admin-account-name{display:flex;flex-direction:column;align-items:flex-start;line-height:1.25}
      body.super-admin-theme .super-admin-account-name strong{font-size:12px}
      body.super-admin-theme .super-admin-account-name small{font-size:10px;color:#7b8798}
      body.super-admin-theme .super-admin-account-menu{position:absolute;z-index:220;right:0;top:calc(100% + 9px);display:grid;min-width:190px;padding:7px;background:#fff;border:1px solid #e4e9f0;border-radius:12px;box-shadow:0 14px 34px rgba(20,35,60,.16)}
      body.super-admin-theme .super-admin-account-menu a,body.super-admin-theme .super-admin-account-menu button{display:flex;width:100%;align-items:center;min-height:40px;padding:9px 11px;border:0;border-radius:8px;background:transparent;color:#29384d;text-align:left;font:inherit;font-size:13px;cursor:pointer}
      body.super-admin-theme .super-admin-account-menu a:hover,body.super-admin-theme .super-admin-account-menu button:hover{background:#f1f4fa;text-decoration:none}
      body.super-admin-theme .super-admin-account-menu form{margin:0}
      body.super-admin-theme .super-admin-account-menu .account-logout{color:#a12e3a}
      body.super-admin-theme .super-admin-sidebar{position:fixed;z-index:140;left:0;top:76px;bottom:12px;width:264px;max-width:264px;display:flex;flex-direction:column;align-items:stretch;gap:7px;overflow-y:auto;overflow-x:visible;margin:0;padding:18px 13px 24px;border-radius:0 20px 20px 0;background:linear-gradient(180deg,#17243a 0%,#1d3852 55%,#17645f 100%);box-shadow:8px 12px 28px rgba(18,34,58,.13)}
      body.super-admin-theme .super-admin-sidebar:before{content:'';display:block;flex:0 0 64px;height:64px;margin:0 0 8px;background:#fff url('{{ asset('images/branding/mahline-logo.webp') }}') center / 220px auto no-repeat;border-radius:8px}
      body.super-admin-theme .super-admin-sidebar .role-menu-home,body.super-admin-theme .super-admin-sidebar .role-menu-group>summary{display:flex;width:100%;min-height:44px;align-items:center;padding:10px 12px;border-radius:10px;color:#dce7f3;font-size:14px;font-weight:600;white-space:normal}
      body.super-admin-theme .super-admin-sidebar .role-menu-home:before{content:'⌂';margin-right:11px;font-size:18px}
      body.super-admin-theme .super-admin-sidebar .role-menu-home:hover,body.super-admin-theme .super-admin-sidebar .role-menu-group>summary:hover,body.super-admin-theme .super-admin-sidebar .role-menu-group[open]>summary{background:rgba(105,153,218,.28);color:#fff;text-decoration:none}
      body.super-admin-theme .super-admin-sidebar .role-menu-group{position:static;flex:0 0 auto}
      body.super-admin-theme .super-admin-sidebar .role-menu-group>summary:after{margin-left:auto}
      body.super-admin-theme .super-admin-sidebar .role-menu-dropdown{position:static;display:grid;min-width:0;max-width:none;margin:3px 0 7px 12px;padding:3px 0 3px 12px;border:0;border-left:2px solid rgba(218,232,246,.2);border-radius:0;box-shadow:none;background:transparent}
      body.super-admin-theme .super-admin-sidebar .role-menu-dropdown a{display:flex;align-items:center;min-height:37px;padding:8px 10px;border-radius:7px;color:#cbd8e7!important;font-size:13px}
      body.super-admin-theme .super-admin-sidebar .role-menu-dropdown a:hover,body.super-admin-theme .super-admin-sidebar .role-menu-dropdown a:focus-visible{background:rgba(255,255,255,.12);color:#fff!important;text-decoration:none}
      body.super-admin-theme .super-admin-sidebar .sidebar-search{width:100%;min-height:42px;margin:2px 0 9px;padding:10px 12px;border:1px solid rgba(221,235,249,.2);border-radius:10px;background:rgba(255,255,255,.1);color:#fff;font:inherit;font-size:13px}
      body.super-admin-theme .super-admin-sidebar .sidebar-search::placeholder{color:#c5d1df}
      body.super-admin-theme .container{width:calc(100% - 264px);max-width:1600px;margin:0 0 0 264px;padding:96px 30px 30px}
      body.super-admin-theme .footer{width:calc(100% - 264px);margin:0 0 0 264px;padding:18px 30px}
      body.super-admin-theme .card{border:1px solid #e7ebf1;border-radius:15px;background:#fff;box-shadow:0 5px 18px rgba(25,42,70,.045);padding:21px}
      body.super-admin-theme .button{border-radius:9px;background:#3155c6;font-weight:700}
      body.super-admin-theme .button:hover{background:#2646ad}
      body.super-admin-theme .button-secondary{background:#edf1fb;color:#304b9e}
      body.super-admin-theme input:not(.sidebar-search),body.super-admin-theme select,body.super-admin-theme textarea{border-color:#dce3ed;border-radius:9px}
      body.super-admin-theme th{background:#f5f7fb;color:#536176}
      @media(max-width:900px){body.super-admin-theme .super-admin-sidebar{width:230px;max-width:230px}body.super-admin-theme .container{width:calc(100% - 230px);margin-left:230px;padding:90px 18px 24px}body.super-admin-theme .footer{width:calc(100% - 230px);margin-left:230px}}
      @media(max-width:680px){body.super-admin-theme .role-header{height:60px;padding:0 12px}body.super-admin-theme .role-header-brand{left:12px;font-size:16px}body.super-admin-theme .super-admin-sidebar{top:60px;bottom:auto;width:100%;max-width:none;max-height:46vh;border-radius:0 0 14px 14px;padding:10px 12px}body.super-admin-theme .super-admin-sidebar:before{padding:2px 10px 8px}body.super-admin-theme .container{width:100%;margin:0;padding:calc(60px + min(46vh, 300px) + 16px) 12px 20px}body.super-admin-theme .footer{width:100%;margin:0;padding:16px}}
    </style>
    @stack('styles')
    <style>
        /* Ndùgu — cooperative_admin filter panels */
        body.cooperative-admin-theme .filters,
        body.cooperative-admin-theme form.filter-form,
        body.cooperative-admin-theme form.filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr));
            align-items: end;
            gap: 14px;
            margin: 0 0 22px;
            padding: 18px;
            border: 1px solid #e2ebe6;
            border-radius: 13px;
            background: linear-gradient(135deg, #fbfdfc 0%, #f4f8f5 100%);
            box-shadow: 0 3px 12px rgba(25, 65, 49, .045);
        }
        body.cooperative-admin-theme .filters > label,
        body.cooperative-admin-theme form.filter-form > label,
        body.cooperative-admin-theme form.filters-form > label {
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            gap: 7px;
            margin: 0;
            color: #385449;
            font-size: 12px;
            font-weight: 750;
            letter-spacing: .015em;
        }
        body.cooperative-admin-theme .filters input:not([type="checkbox"]):not([type="radio"]),
        body.cooperative-admin-theme .filters select,
        body.cooperative-admin-theme form.filter-form input:not([type="checkbox"]):not([type="radio"]),
        body.cooperative-admin-theme form.filter-form select,
        body.cooperative-admin-theme form.filters-form input:not([type="checkbox"]):not([type="radio"]),
        body.cooperative-admin-theme form.filters-form select {
            width: 100%;
            min-width: 0;
            min-height: 44px;
            margin: 0;
            padding: 10px 12px;
            border: 1px solid #d5e1da;
            border-radius: 9px;
            outline: none;
            background: #fff;
            color: #203b30;
            font: inherit;
            font-size: 13px;
            box-shadow: 0 1px 2px rgba(20, 55, 42, .035);
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        body.cooperative-admin-theme .filters :is(input, select):focus,
        body.cooperative-admin-theme form.filter-form :is(input, select):focus,
        body.cooperative-admin-theme form.filters-form :is(input, select):focus {
            border-color: #39866a;
            box-shadow: 0 0 0 3px rgba(57, 134, 106, .13);
        }
        body.cooperative-admin-theme .filters > .button,
        body.cooperative-admin-theme form.filter-form > .button,
        body.cooperative-admin-theme form.filters-form > .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            margin: 0;
            padding: 10px 17px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 750;
            white-space: nowrap;
        }
        body.cooperative-admin-theme .filters > .button:not(.button-secondary),
        body.cooperative-admin-theme form.filter-form > .button:not(.button-secondary),
        body.cooperative-admin-theme form.filters-form > .button:not(.button-secondary) {
            background: #176b57;
            color: #fff;
        }
        body.cooperative-admin-theme .filters > .button-secondary,
        body.cooperative-admin-theme form.filter-form > .button-secondary,
        body.cooperative-admin-theme form.filters-form > .button-secondary {
            border: 1px solid #d4e5dc;
            background: #edf6f0;
            color: #245640;
        }
        body.cooperative-admin-theme .filters > .button:hover,
        body.cooperative-admin-theme form.filter-form > .button:hover,
        body.cooperative-admin-theme form.filters-form > .button:hover {
            filter: brightness(.97);
            text-decoration: none;
        }
        @media (max-width: 640px) {
            body.cooperative-admin-theme .filters,
            body.cooperative-admin-theme form.filter-form,
            body.cooperative-admin-theme form.filters-form {
                grid-template-columns: minmax(0, 1fr);
                gap: 12px;
                padding: 14px;
            }
            body.cooperative-admin-theme .filters > .button,
            body.cooperative-admin-theme form.filter-form > .button,
            body.cooperative-admin-theme form.filters-form > .button {
                width: 100%;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            body.cooperative-admin-theme .filters :is(input, select) {
                transition: none;
            }
        }
    </style>
    @include('layouts.partials.responsive-ui')
</head>
<body class="{{ auth()->user()?->hasRole('cooperative_admin') ? 'cooperative-admin-theme' : (auth()->user()?->hasRole('super_admin') ? 'super-admin-theme' : '') }}">
<header class="topbar">
    @if(auth()->check())
        @php($currentUser = auth()->user())
        @php($assignedCooperativesForContext = $currentUser->hasRole('super_admin') ? $currentUser->cooperatives()->get(['cooperatives.id', 'name', 'translations']) : collect())
        @php($activeCooperativeContext = $assignedCooperativesForContext->firstWhere('id', session('backoffice.selected_cooperative_id')))
        @if($currentUser->hasRole('super_admin') && session()->has('backoffice.selected_cooperative_id') && ! $activeCooperativeContext)
            @php(session()->forget('backoffice.selected_cooperative_id'))
        @endif
        <div class="role-header">
            <div class="brand"><a class="mahline-brand-link" href="{{ $currentUser->hasRole('super_admin_root') ? route('root.backoffice.dashboard') : ($currentUser->hasRole('user') ? route('user.dashboard') : route('backoffice.dashboard')) }}" aria-label="MAHLINE — tableau de bord"><x-branding.logo height="40" /></a></div>
            <div class="role-header-actions">
                @include('layouts.partials.language-select', [
                    'id' => 'internal-locale',
                    'labelKey' => 'navigation.language',
                    'preferenceAction' => route('preferences.locale.update'),
                    'dark' => true,
                ])
                @if($currentUser->hasRole('super_admin') && $assignedCooperativesForContext->isNotEmpty())
                    <form method="POST" action="{{ route('backoffice.cooperative-context.select') }}" class="header-cooperative-context">
                        @csrf
                        <label class="sr-only" for="header-cooperative-context-id">{{ __('dashboard.select_working_cooperative') }}</label>
                        <select id="header-cooperative-context-id" name="cooperative_id" required aria-label="{{ __('dashboard.select_working_cooperative') }}">
                            <option value="">{{ __('dashboard.choose_cooperative') }}</option>
                            @foreach($assignedCooperativesForContext as $assignedCooperative)
                                <option value="{{ $assignedCooperative->getKey() }}" @selected((string) optional($activeCooperativeContext)->getKey() === (string) $assignedCooperative->getKey())>{{ $assignedCooperative->localized_name }}</option>
                            @endforeach
                        </select>
                        <button type="submit">{{ __('dashboard.access_cooperative') }}</button>
                    </form>
                @endif
                @if (! $currentUser->hasRole('delivery_carrier'))
                    @include('notifications._bell')
                @endif
                @if ($currentUser->hasAnyRole(['super_admin', 'cooperative_admin']))
                    @php($profileImage = $currentUser->profileImage)
                    <details class="super-admin-account">
                        <summary aria-label="{{ __('navigation.account_menu') }}">
                            @if ($profileImage)
                                <img src="{{ route('media.private', $profileImage) }}" alt="{{ __('navigation.profile_photo') }}">
                            @else
                                <span class="super-admin-account-avatar">{{ mb_strtoupper(mb_substr((string) ($currentUser->first_name ?: $currentUser->display_name ?: 'M'), 0, 1)) }}</span>
                            @endif
                            <span class="super-admin-account-name">
                                <strong>{{ trim(($currentUser->first_name ?? '').' '.($currentUser->last_name ?? '')) ?: ($currentUser->display_name ?: $currentUser->email) }}</strong>
                                <small>{{ $currentUser->hasRole('cooperative_admin') ? __('navigation.cooperative_admin_role_label') : __('navigation.super_admin_role_label') }}</small>
                            </span>
                            <span aria-hidden="true">⌄</span>
                        </summary>
                        <div class="super-admin-account-menu">
                            <a href="{{ route('backoffice.profile.edit') }}">{{ __('navigation.staff_profile') }}</a>
                            <form method="POST" action="{{ route('authentication.logout') }}">
                                @csrf
                                <button class="account-logout" type="submit">{{ __('navigation.logout') }}</button>
                            </form>
                        </div>
                    </details>
                @else
                    <form method="POST" action="{{ route('authentication.logout') }}">
                        @csrf
                        <button class="role-logout" type="submit">{{ __('navigation.logout') }}</button>
                    </form>
                @endif
            </div>
        </div>
        @if($currentUser->hasRole('delivery_carrier'))
            <nav class="role-menu" aria-label="{{ __('navigation.carrier_space') }}"><a class="role-menu-home" href="{{ route('delivery.missions.index') }}">{{ __('navigation.missions') }}</a><details class="role-menu-group"><summary>{{ __('navigation.my_account') }}</summary><div class="role-menu-dropdown"><a href="{{ route('security.password.edit') }}">{{ __('navigation.password') }}</a></div></details></nav>
        @elseif($currentUser->hasRole('super_admin'))
            <nav class="role-menu super-admin-sidebar" aria-label="{{ __('navigation.super_admin_navigation') }}">
                <input class="sidebar-search" type="search" placeholder="{{ __('navigation.search_menu_placeholder') }}" aria-label="{{ __('navigation.search_menu_label') }}" data-sidebar-search>
                <a class="role-menu-home" href="{{ route('backoffice.dashboard') }}">{{ __('navigation.dashboard') }}</a>
                @if($activeCooperativeContext)
                    <details class="role-menu-group" open>
                        <summary>{{ __('dashboard.active_cooperative_context') }} · {{ $activeCooperativeContext->localized_name }}</summary>
                        <div class="role-menu-dropdown">
                            @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)<a href="{{ route('backoffice.catalogs.index', ['cooperative' => $activeCooperativeContext->getKey()]) }}">{{ __('dashboard.catalogues_link') }}</a>@endcan
                            @can('viewAny', \App\Domains\Categories\Models\Category::class)<a href="{{ route('backoffice.categories.index', ['cooperative' => $activeCooperativeContext->getKey()]) }}">{{ __('dashboard.categories_link') }}</a>@endcan
                            @can('viewAny', \App\Domains\Products\Models\Product::class)<a href="{{ route('backoffice.products.index', ['cooperative' => $activeCooperativeContext->getKey()]) }}">{{ __('dashboard.products_link') }}</a>@endcan
                        </div>
                    </details>
                @endif
                <details class="role-menu-group" open><summary>{{ __('navigation.management') }}</summary><div class="role-menu-dropdown">
                    @can('viewAny', \App\Domains\Cooperatives\Models\Cooperative::class)<a href="{{ route('backoffice.cooperatives.index') }}">{{ __('navigation.assigned_cooperatives') }}</a>@endcan
                    @can('viewAny', \App\Domains\Identity\Users\Models\User::class)<a href="{{ route('backoffice.users.index') }}">{{ __('navigation.users') }}</a>@endcan
                </div></details>
                <details class="role-menu-group" open><summary>{{ __('navigation.activity') }}</summary><div class="role-menu-dropdown">
                    <a href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('navigation.all_orders') }}</a>
                    @if($currentUser->hasPermission('inventory.stock.view'))<a href="{{ route('backoffice.inventory.index') }}">{{ __('navigation.inventory') }}</a>@endif
                    @if($currentUser->hasPermission('accounting.fixed_assets.view') && $activeCooperativeContext)
                        <a href="{{ route('backoffice.accounting.fixed-assets.index', $activeCooperativeContext->getKey()) }}">{{ __('navigation.fixed_assets') }}</a>
                    @endif
                    @if($currentUser->hasPermission('inventory.security_reports.view'))<a href="{{ route('inventory.security-reports.index') }}">{{ __('dashboard.stock_security_reports') }}</a>@endif
                    @can('finance.invoices.view')<a href="{{ route('backoffice.finance.invoices.index') }}">{{ __('navigation.invoices') }}</a>@endcan
                    <a href="{{ route('notifications.index') }}">{{ __('notifications.page_title') }}</a>
                </div></details>
                @if(isset($cooperative))
                    <details class="role-menu-group">
                        <summary>{{ __('navigation.catalogue') }} · {{ $cooperative->localized_name }}</summary>
                        <div class="role-menu-dropdown">
                            @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)<a href="{{ route('backoffice.catalogs.index', ['cooperative'=>$cooperative->getKey()]) }}">{{ __('navigation.catalogues') }}</a>@endcan
                            @can('viewAny', \App\Domains\Categories\Models\Category::class)<a href="{{ route('backoffice.categories.index', ['cooperative'=>$cooperative->getKey()]) }}">{{ __('navigation.categories') }}</a>@endcan
                            @can('viewAny', \App\Domains\Products\Models\Product::class)<a href="{{ route('backoffice.products.index', ['cooperative'=>$cooperative->getKey()]) }}">{{ __('navigation.products') }}</a>@endcan
                        </div>
                    </details>
                @endif
                <details class="role-menu-group"><summary>{{ __('navigation.my_account') }}</summary><div class="role-menu-dropdown"><a href="{{ route('backoffice.profile.edit') }}">{{ __('navigation.staff_profile') }}</a><a href="{{ route('backoffice.profile.address.edit') }}">{{ __('navigation.my_address') }}</a><a href="{{ route('security.password.edit') }}">{{ __('navigation.password') }}</a><a href="{{ route('backoffice.security.sessions.index') }}">{{ __('navigation.sessions') }}</a><a href="{{ route('backoffice.security.devices.index') }}">{{ __('navigation.trusted_devices') }}</a><a href="{{ route('backoffice.security.api-tokens.index') }}">{{ __('navigation.api_tokens') }}</a></div></details>
            </nav>
        @elseif($currentUser->hasRole('cooperative_admin'))
            <nav class="role-menu cooperative-sidebar" aria-label="{{ __('navigation.cooperative_admin_navigation') }}">
                <a class="role-menu-home" href="{{ route('backoffice.dashboard') }}">{{ __('navigation.dashboard') }}</a>
                <details class="role-menu-group" open>
                    <summary>{{ __('navigation.catalogue') }}</summary>
                    <div class="role-menu-dropdown">
                        @can('viewAny', \App\Domains\Cooperatives\Models\Cooperative::class)
                            <a href="{{ route('backoffice.cooperatives.index') }}">{{ __('navigation.cooperative_sheet') }}</a>
                        @endcan
                        @if ($currentUser->cooperative_id)
                            @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)
                                <a href="{{ route('backoffice.catalogs.index', ['cooperative' => $currentUser->cooperative_id]) }}">{{ __('navigation.catalogues') }}</a>
                            @endcan
                            @can('viewAny', \App\Domains\Categories\Models\Category::class)
                                <a href="{{ route('backoffice.categories.index', ['cooperative' => $currentUser->cooperative_id]) }}">{{ __('navigation.categories') }}</a>
                            @endcan
                            @can('viewAny', \App\Domains\Products\Models\Product::class)
                                <a href="{{ route('backoffice.products.index', ['cooperative' => $currentUser->cooperative_id]) }}">{{ __('navigation.products') }}</a>
                            @endcan
                        @endif
                    </div>
                </details>
                @can('viewAny', \App\Domains\Identity\Users\Models\User::class)
                    <details class="role-menu-group">
                        <summary>{{ __('navigation.users') }}</summary>
                        <div class="role-menu-dropdown">
                            <a href="{{ route('backoffice.users.index') }}">{{ __('navigation.view_cooperative_users') }}</a>
                        </div>
                    </details>
                @endcan
                <details class="role-menu-group" open>
                    <summary>{{ __('navigation.operations') }}</summary>
                    <div class="role-menu-dropdown">
                        @if($currentUser->hasPermission('inventory.stock.view'))
                            <a href="{{ route('backoffice.inventory.index') }}">{{ __('navigation.inventory') }}</a>
                        @endif
                        @if($currentUser->hasPermission('accounting.fixed_assets.view') && $currentUser->cooperative_id)
                            <a href="{{ route('backoffice.accounting.fixed-assets.index', $currentUser->cooperative_id) }}">{{ __('navigation.fixed_assets') }}</a>
                        @endif
                        @if($currentUser->hasPermission('membership.view'))
                            <a href="{{ route('backoffice.membership.index') }}">{{ __('navigation.membership') }}</a>
                        @endif
                        @if($currentUser->hasRole('cooperative_admin'))
                            <a href="{{ route('backoffice.treasury.index') }}">{{ __('navigation.treasury') }}</a>
                        @endif
                        @if($currentUser->hasPermission('inventory.security_reports.view'))
                            <a href="{{ route('inventory.security-reports.index') }}">{{ __('dashboard.stock_security_reports') }}</a>
                        @endif
                        <a href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('navigation.all_orders') }}</a>
                        @can('finance.invoices.view')
                            <a href="{{ route('backoffice.finance.invoices.index') }}">{{ __('navigation.invoices') }}</a>
                        @endcan
                    </div>
                </details>
                <details class="role-menu-group">
                    <summary>{{ __('navigation.my_account') }}</summary>
                    <div class="role-menu-dropdown">
                        <a href="{{ route('backoffice.profile.edit') }}">{{ __('navigation.profile') }}</a>
                        <a href="{{ route('security.password.edit') }}">{{ __('navigation.password') }}</a>
                        <a href="{{ route('backoffice.security.sessions.index') }}">{{ __('navigation.sessions') }}</a>
                        <a href="{{ route('backoffice.security.devices.index') }}">{{ __('navigation.trusted_devices') }}</a>
                        <a href="{{ route('backoffice.security.api-tokens.index') }}">{{ __('navigation.api_tokens') }}</a>
                    </div>
                </details>
            </nav>
        @elseif($currentUser->hasRole('user'))
            <nav class="role-menu" aria-label="{{ __('navigation.user_navigation') }}"><a class="role-menu-home" href="{{ route('user.dashboard') }}">{{ __('navigation.dashboard') }}</a><details class="role-menu-group"><summary>{{ __('navigation.activity') }}</summary><div class="role-menu-dropdown"><a href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('navigation.preparation_orders') }}</a>@if($currentUser->hasPermission('inventory.stock.view'))<a href="{{ route('backoffice.inventory.index') }}">{{ __('navigation.stock') }}</a>@endif</div></details><details class="role-menu-group"><summary>{{ __('navigation.my_account') }}</summary><div class="role-menu-dropdown"><a href="{{ route('backoffice.profile.edit') }}">{{ __('navigation.profile') }}</a><a href="{{ route('security.password.edit') }}">{{ __('navigation.password') }}</a><a href="{{ route('backoffice.security.sessions.index') }}">{{ __('navigation.sessions') }}</a><a href="{{ route('backoffice.security.devices.index') }}">{{ __('navigation.trusted_devices') }}</a></div></details></nav>
        @endif
    @endif
</header>

<main class="container">
    @include('layouts.partials.breadcrumb')
    @if(session('success'))
        <div class="alert alert-success" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    {{ __('navigation.cooperative_admin_footer') }}
</footer>
@include('identity.security.session-warning')
@stack('scripts')
@if(auth()->user()?->hasRole('super_admin'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.querySelector('[data-sidebar-search]');
    const sidebar = document.querySelector('.super-admin-sidebar');
    if (!search || !sidebar) return;
    search.addEventListener('input', function () {
        const term = this.value.trim().toLocaleLowerCase();
        sidebar.querySelectorAll('.role-menu-home, .role-menu-group').forEach(function (item) {
            item.hidden = term !== '' && !item.textContent.toLocaleLowerCase().includes(term);
        });
    });
});
</script>
@endif
@include('identity.partials.password-enhancements')
</body>
</html>