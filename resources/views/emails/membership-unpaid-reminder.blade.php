@extends('emails.layout')

@section('title', 'Subscribe to Membership')

@section('content')
    <p>Hi {{ $user->profile->first_name ?? 'there' }},</p>
    <h1>Subscribe to Membership</h1>
    <p>You haven’t selected a FAJIRI membership plan or made your contribution yet.</p>
    <p>Your contribution helps support our humanitarian programs and meet identified needs.</p>
    <p>Choose a plan to get started and contribute today to remain part of the FAJIRI Global Family and proceed to downloading our mobile app from the Google Play and Apple App Stores.</p>

    <a href="{{ config('app.frontend_url') }}/choose-plan" class="btn">Choose a plan</a>

    <p><strong><em>Together We Give. Together We Rise.</em></strong></p>
@endsection
