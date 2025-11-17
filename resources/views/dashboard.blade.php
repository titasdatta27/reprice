@extends('layouts.master')

@section('title', 'Dashboard')

@section('main')

    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <h4 class="text-primary fw-bold"> Quick Links </h4>
            </div>
        </div>
        <div class="row">
            <div style="cursor:pointer" onclick="window.open('/repricer/ebay')" class="col-xl-3 col-lg-4 col-md-6 col-12">
                <div class="col">
                    <div class="card p-4">
                        <div class="card-body">
                            <h4> Ebay One Repricer </h4>
                        </div>
                    </div>
                </div>
            </div>
            <div style="cursor:pointer" onclick="window.open('/repricer/amazon')" class="col-xl-3 col-lg-4 col-md-6 col-12">
                <div class="col">
                    <div class="card p-5">
                        <div class="card-body p-5">
                            <h4> Amazon FBM Repricer </h4>
                        </div>
                    </div>
                </div>
            </div>
            <div style="cursor:pointer" onclick="window.open('/repricer/amazon-fba')" class="col-xl-3 col-lg-4 col-md-6 col-12">
                <div class="col">
                    <div class="card p-5">
                        <div class="card-body p-5">
                            <h4> Amazon FBA Repricer </h4>
                        </div>
                    </div>
                </div>
            </div>
            <div style="cursor:pointer" onclick="window.open('/select-products/shopping')" class="col-xl-3 col-lg-4 col-md-6 col-12">
                <div class="col">
                    <div class="card p-5">
                        <div class="card-body p-5">
                            <h4> G-Shopping Repricer </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
