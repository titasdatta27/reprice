<aside id="layout-menu" class="layout-menu menu-vertical menu">

    <div class="app-brand demo ">
        <a href="/" class="app-brand-link">

            <a href="/" class="app-brand-link">
                <span class="app-brand-logo demo">
                    <span class="text-primary">
                        <img width="40px" src="https://new-tm.5coremanagement.com/images/favicon.png?1755981711" alt="">
                    </span>
                </span>
                <span style="font-size:1.2rem"
                    class="app-brand-text demo menu-text fw-bold mt-1 ms-1">{{ config('app.shname') }}</span>
            </a>

            <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
                <i class="icon-base ph ph-text-indent"></i>
            </a>

        </a>

        {{-- <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
            <i class="icon-base ti tabler-x d-block d-xl-none"></i>
            <i class="ph ph-text-indent"></i>
        </a> --}}
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1 mt-5">
        <li class="menu-item {{ request()->is('/') ? 'active' : '' }}">
            <a href="/" class="menu-link">
                <i class="menu-icon icon-base ph-duotone ph-speedometer"></i>
                <div>Dashboard</div>
            </a>
        </li>

        <li class="menu-item {{ request()->is('/lmp-master') ? 'active' : '' }}">
            <a href="/pricing-master" class="menu-link">
                <i class="menu-icon icon-base ph-duotone ph-asterisk"></i>
                <div>Pricing Master</div>
            </a>
        </li>

        <li class="menu-item {{ request()->is('/lmp-master') ? 'active' : '' }}">
            <a href="/lmp-master" class="menu-link">
                <i class="menu-icon icon-base ph-duotone ph-asterisk"></i>
                <div>LMP Master</div>
            </a>
        </li>

        <li class="menu-item {{ request()->is('sku-masters/*') ? 'open active' : '' }}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ph ph-tornado"></i>
                <div>SKU & EPIDs</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ request()->is('select-products/ebay') ? 'active' : '' }}">
                    <a href="/select-products/ebay" class="menu-link">
                        <div>Ebay</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('select-products/amazon') ? 'active' : '' }}">
                    <a href="/select-products/amazon" class="menu-link">
                        <div>Amazon - FBM</div>
                    </a>
                </li>
                {{-- <li class="menu-item {{ request()->is('sku-masters/amazon-fba') ? 'active' : '' }}">
                    <a href="/sku-masters/amazon-fba" class="menu-link">
                        <div>Amazon - FBA</div>
                    </a>
                </li> --}}
                <li class="menu-item {{ request()->is('select-products/shopping') ? 'active' : '' }}">
                    <a href="/select-products/shopping" class="menu-link">
                        <div>Google Shopping</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('select-products/walmart') ? 'active' : '' }}">
                    <a href="/select-products/walmart" class="menu-link">
                        <div>Walmart</div>
                    </a>
                </li>

            </ul>
        </li>

        <li class="menu-item {{ request()->is('repricer/*') ? 'open active' : '' }}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ph-duotone ph-tag"></i>
                <div>LMP Grids</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ request()->is('repricer/ebay') ? 'active' : '' }}">
                    <a href="/repricer/ebay" class="menu-link">
                        <div>Ebay</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/amazon') ? 'active' : '' }}">
                    <a href="/repricer/amazon" class="menu-link">
                        <div>Amazon</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/doba') ? 'active' : '' }}">
                    <a href="/repricer/doba" class="menu-link">
                        <div>Doba</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/wayfair') ? 'active' : '' }}">
                    <a href="/repricer/wayfair" class="menu-link">
                        <div>Wayfair</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/temu') ? 'active' : '' }}">
                    <a href="/repricer/temu" class="menu-link">
                        <div>Temu</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/bestbuy') ? 'active' : '' }}">
                    <a href="/repricer/bestbuy" class="menu-link">
                        <div>Best Buy</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/walmart') ? 'active' : '' }}">
                    <a href="/repricer/walmart" class="menu-link">
                        <div>Walmart</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/aliexpress') ? 'active' : '' }}">
                    <a href="/repricer/aliexpress" class="menu-link">
                        <div>Ali Express</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/tiktok') ? 'active' : '' }}">
                    <a href="/repricer/tiktok" class="menu-link">
                        <div>Tiktok Shop</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/shopping') ? 'active' : '' }}">
                    <a href="/repricer/shopping" class="menu-link">
                        <div>Google Shopping</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('repricer/reverb') ? 'active' : '' }}">
                    <a href="/repricer/reverb" class="menu-link">
                        <div>Reverb</div>
                    </a>
                </li>
                {{-- <li class="menu-item">
                    <a href="javascript:void(0);" class="menu-link menu-toggle">
                        <div data-i18n="Products">Products</div>
                    </a>
                    <ul class="menu-sub">
                        <li class="menu-item">
                            <a href="app-ecommerce-product-list.html" class="menu-link">
                                <div data-i18n="Product List">Product List</div>
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="app-ecommerce-product-add.html" class="menu-link">
                                <div data-i18n="Add Product">Add Product</div>
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="app-ecommerce-category-list.html" class="menu-link">
                                <div data-i18n="Category List">Category List</div>
                            </a>
                        </li>
                    </ul>
                </li> --}}
            </ul>
        </li>

        <li class="menu-item {{ request()->is('repricer/*') ? 'open active' : '' }}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ph-duotone ph-robot"></i>
                <div> Automations </div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ request()->is('automation/ebay') ? 'active' : '' }}">
                    <a href="/automation/ebay" class="menu-link">
                        <div>Ebay</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('automation/amazon') ? 'active' : '' }}">
                    <a href="/automation/amazon" class="menu-link">
                        <div>Amazon</div>
                    </a>
                </li>
            </ul>
        </li>

        <li class="menu-item {{ request()->is('audit-logs/*') ? 'open active' : '' }}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ph-duotone ph-binoculars"></i>
                <div>Audit Logs</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ request()->is('audit-logs/ebay') ? 'active' : '' }}">
                    <a onclick="alert('Coming Soon')" class="menu-link">
                        <span class="badge bg-danger">COMING SOON</span>
                    </a>
                </li>
            </ul>
        </li>

        <li class="menu-header small">
            <span class="menu-header-text">
                Promotions
            </span>
        </li>

        <li class="menu-item {{ request()->is('audit-logs/*') ? 'open active' : '' }}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ph-duotone ph-megaphone"></i>
                <div>
                    Promotions
                </div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ request()->is('promotions/ebay') ? 'active' : '' }}">
                    <a href="/promotions/ebay" class="menu-link">
                        Ebay
                    </a>
                </li>
            </ul>
        </li>

    </ul>
</aside>