@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop
@section('plugins.BsDatepicker', true)
@section('plugins.Chartjs', true)

@section('content')
    @php
        $callout_count = count($callouts);
    @endphp
    <div class="row">
        @foreach ($callouts as $callout)
            @if ($callout_count % 4 === 0)
                <div class="col-12 col-sm-6 col-xl-3 mb-3">
                    <div class="ap-kpi-card {{ $callout['class'] }}">
                        <div class="ap-kpi-header">
                            <h2 class="ap-kpi-title">{{ $callout['title'] }}</h2>
                            @if(!empty($callout['icon']))
                                <span class="ap-kpi-icon" aria-hidden="true">
                                    <i class="{{ $callout['icon'] }}"></i>
                                </span>
                            @endif
                        </div>
                        <div>
                            {!! $callout['value'] !!}
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="{{ $statCard['title'] }}" theme="{{ $statCard['theme'] }}" icon="{{ $statCard['icon'] }}" collapsible>
                <div class="ap-filter-bar">
                    <div class="row align-items-end">
                        <div class="col-12 col-md-4 col-lg-3 mb-2 mb-md-0">
                            <x-adminlte-select2 id="filter" name="filter" label="Filter" fgroup-class="mb-0" igroup-size="md" enable-old-support>
                                @foreach ($range as $single)
                                    <option value="{{ $single }}" {{ isset($_GET['filter']) ? ($_GET['filter'] == $single ? 'selected' : '') : '' }}>{{ $single }}</option>
                                @endforeach
                            </x-adminlte-select2>
                        </div>
                        <div class="col-12 col-md-8 col-lg-9">
                            <div class="customDate">
                                <div class="row">
                                    <div class="col-12 col-sm-6 mb-2 mb-sm-0">
                                        <div class="form-group mb-0">
                                            <label for="fromDate" class="control-label">From</label>
                                            <div class="input-group date">
                                                <input id="fromDate" type="text" name="fromDate" class="form-control filterdate" value="{{ isset($_GET['fromDate']) ? $_GET['fromDate'] : '' }}" placeholder="YYYY-MM-DD" onchange="lineChartData()">
                                                <div class="input-group-append">
                                                    <span class="input-group-text">
                                                        <i class="fas fa-calendar" aria-hidden="true"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <div class="form-group mb-0">
                                            <label for="toDate" class="control-label">To</label>
                                            <div class="input-group date">
                                                <input id="toDate" type="text" name="toDate" class="form-control filterdate" value="{{ isset($_GET['toDate']) ? $_GET['toDate'] : '' }}" placeholder="YYYY-MM-DD" onchange="lineChartData()">
                                                <div class="input-group-append">
                                                    <span class="input-group-text">
                                                        <i class="fas fa-calendar" aria-hidden="true"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ap-chart-wrap">
                    <canvas id="statistic"></canvas>
                </div>
                <x-slot name="footerSlot"></x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
