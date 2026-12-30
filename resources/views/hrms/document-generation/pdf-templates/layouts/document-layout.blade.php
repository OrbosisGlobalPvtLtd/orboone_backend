<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Document')</title>

    @php
    $companySettings = \Illuminate\Support\Facades\DB::table('company_settings')->first();
    $companyPhone = !empty($companySettings->phone) ? $companySettings->phone : (!empty($company_phone) ? $company_phone : '+91-8770702092');
    $companyEmail = !empty($companySettings->email) ? $companySettings->email : (!empty($company_email) ? $company_email : 'info@orbosis.com');
    $companyGstin = !empty($companySettings->gstin) ? $companySettings->gstin : (!empty($company_gstin) ? $company_gstin : '23AAECO8032D1ZU');
    $resolvedCityState = trim((!empty($company_city) ? $company_city : '') . ', ' . (!empty($company_state) ? $company_state : '') . ', ' . (!empty($company_country) ? $company_country : ''), ', ');
    $companyLocation = !empty($companySettings->address)
        ? $companySettings->address
        : (!empty($company_address)
            ? $company_address
            : (!empty($resolvedCityState) ? $resolvedCityState : 'Indore, Madhya Pradesh, India'));
    $rawWebsite = !empty($companySettings->website) ? $companySettings->website : (!empty($company_website) ? $company_website : 'www.orbosis.com');
    $companyWebsite = preg_replace('#^https?://#i', '', $rawWebsite);

    $isPreviewMode = $isPreview ?? false;
    $headerSrc = $isPreviewMode
    ? asset('assets/hrms/document-letterhead/header.png')
    : public_path('assets/hrms/document-letterhead/header.png');

    $footerSrc = $isPreviewMode
    ? asset('assets/hrms/document-letterhead/footer.png')
    : public_path('assets/hrms/document-letterhead/footer.png');

    $iconPhoneSrc = $isPreviewMode
    ? asset('assets/hrms/document-letterhead/icon-phone.png')
    : public_path('assets/hrms/document-letterhead/icon-phone.png');

    $iconEmailSrc = $isPreviewMode
    ? asset('assets/hrms/document-letterhead/icon-email.png')
    : public_path('assets/hrms/document-letterhead/icon-email.png');

    $iconLocationSrc = $isPreviewMode
    ? asset('assets/hrms/document-letterhead/icon-location.png')
    : public_path('assets/hrms/document-letterhead/icon-location.png');

    $iconWebsiteSrc = $isPreviewMode
    ? asset('assets/hrms/document-letterhead/icon-website.png')
    : public_path('assets/hrms/document-letterhead/icon-website.png');
    @endphp

    @if($isPreview ?? false)
    <style>
        html {
            overflow-x: hidden;
        }

        body {
            background-color: #f1f5f9;
            margin: 0;
            padding: 24px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 12px;
            color: #111827;
            line-height: 1.55;
            overflow-x: hidden;
        }

        .preview-pages-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
            width: 100%;
            transition: transform 0.2s ease;
        }

        .a4-page {
            background: white;
            width: 210mm;
            min-height: 297mm;
            height: 297mm;
            max-height: 297mm;
            padding: 100px 42px 78px 42px;
            box-sizing: border-box;
            position: relative;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
        }

        .a4-page:empty {
            display: none !important;
        }

        .a4-header {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 95px;
        }

        .a4-header img {
            width: 100%;
            height: auto;
        }

        .a4-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 72px;
        }

        .a4-footer-strip img {
            width: 100%;
            height: auto;
            display: block;
        }

        .footer-contact {
            width: 100%;
            padding: 5px 38px 0 38px;
            box-sizing: border-box;
            color: #1B84A6;
            font-size: 10.5px;
            line-height: 1.35;
            font-weight: 500;
        }

        .footer-contact-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        .footer-contact-table td {
            border: none;
            padding: 0;
            vertical-align: top;
        }

        .footer-left {
            width: 33%;
            text-align: left;
        }

        .footer-center {
            width: 34%;
            text-align: center;
            font-size: 12px;
            padding-top: 8px !important;
            letter-spacing: .5px;
        }

        .footer-right {
            width: 33%;
            text-align: left;
        }

        .footer-row {
            white-space: nowrap;
        }

        .footer-icon {
            color: #1B84A6;
            font-weight: bold;
            display: inline-block;
            width: 16px;
        }

        .footer-icon-img {
            width: 11px;
            height: 11px;
            vertical-align: middle;
            margin-right: 5px;
            display: inline-block;
        }

        .a4-content {
            width: 100%;
            position: relative;
        }

        .page-break:first-child {
            page-break-before: auto !important;
            break-before: auto !important;
        }

        .pdf-content>.page-break:first-child {
            page-break-before: auto !important;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 15px;
        }

        .table th,
        .table td {
            border: 1px solid #d1d5db;
            padding: 7px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-justify {
            text-align: justify;
        }

        .font-bold {
            font-weight: bold;
        }

        .mt-2 {
            margin-top: 8px;
        }

        .mt-4 {
            margin-top: 16px;
        }

        .mt-8 {
            margin-top: 32px;
        }

        .mb-2 {
            margin-bottom: 8px;
        }

        .mb-4 {
            margin-bottom: 16px;
        }

        .signature-section {
            margin-top: 40px;
            width: 100%;
        }

        .signature-block {
            page-break-inside: avoid;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        .signature-table td {
            border: none;
            padding: 0;
            width: 50%;
            vertical-align: bottom;
        }
    </style>
    @else
    <style>
        @page {
            size: A4;
            margin: 100px 42px 78px 42px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111827;
            line-height: 1.55;
        }

        .pdf-header {
            position: fixed;
            top: -100px;
            left: -42px;
            right: -42px;
            height: 95px;
        }

        .pdf-header img {
            width: 100%;
            height: auto;
        }

        .pdf-footer {
            position: fixed;
            bottom: -78px;
            left: -42px;
            right: -42px;
            height: 72px;
        }

        .pdf-footer-strip img {
            width: 100%;
            height: auto;
            display: block;
        }

        .footer-contact {
            width: 100%;
            padding: 5px 38px 0 38px;
            box-sizing: border-box;
            color: #1B84A6;
            font-size: 10.5px;
            line-height: 1.35;
            font-weight: 500;
        }

        .footer-contact-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        .footer-contact-table td {
            border: none;
            padding: 0;
            vertical-align: top;
        }

        .footer-left {
            width: 33%;
            text-align: left;
        }

        .footer-center {
            width: 34%;
            text-align: center;
            font-size: 12px;
            padding-top: 8px !important;
            letter-spacing: .5px;
        }

        .footer-right {
            width: 33%;
            text-align: left;
        }

        .footer-row {
            white-space: nowrap;
        }

        .footer-icon {
            color: #1B84A6;
            font-weight: bold;
            display: inline-block;
            width: 16px;
        }

        .footer-icon-img {
            width: 11px;
            height: 11px;
            vertical-align: middle;
            margin-right: 5px;
            display: inline-block;
        }

        .pdf-content {
            margin-top: 0;
        }

        .page-break {
            page-break-before: always;
        }

        .page-break:first-child {
            page-break-before: auto !important;
            break-before: auto !important;
        }

        .pdf-content>.page-break:first-child {
            page-break-before: auto !important;
        }

        .avoid-break {
            page-break-inside: avoid;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 15px;
        }

        .table th,
        .table td {
            border: 1px solid #d1d5db;
            padding: 7px;
        }

        h1,
        h2,
        h3,
        h4 {
            color: #111827;
            margin-top: 0;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-justify {
            text-align: justify;
        }

        .font-bold {
            font-weight: bold;
        }

        .mt-2 {
            margin-top: 8px;
        }

        .mt-4 {
            margin-top: 16px;
        }

        .mt-8 {
            margin-top: 32px;
        }

        .mb-2 {
            margin-bottom: 8px;
        }

        .mb-4 {
            margin-bottom: 16px;
        }

        .signature-section {
            margin-top: 40px;
            width: 100%;
        }

        .signature-block {
            page-break-inside: avoid;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        .signature-table td {
            border: none;
            padding: 0;
            width: 50%;
            vertical-align: bottom;
        }
    </style>
    @endif

    @yield('styles')
</head>

<body>
    @if($isPreview ?? false)
    <div id="raw-content" style="display: none;">
        @yield('content')
    </div>

    <div id="pages-container" class="preview-pages-container"></div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const raw = document.getElementById("raw-content");
            const container = document.getElementById("pages-container");
            const headerSrc = "{{ $headerSrc }}";
            const footerSrc = "{{ $footerSrc }}";
            const iconPhoneSrc = "{{ $iconPhoneSrc }}";
            const iconEmailSrc = "{{ $iconEmailSrc }}";
            const iconLocationSrc = "{{ $iconLocationSrc }}";
            const iconWebsiteSrc = "{{ $iconWebsiteSrc }}";

            const footerHtml = `
                    <div class="a4-footer">
                        <div class="a4-footer-strip">
                            <img src="${footerSrc}" alt="Footer">
                        </div>
                        <div class="footer-contact">
                            <table class="footer-contact-table">
                                <tr>
                                    <td class="footer-left">
                                        <div class="footer-row"><img class="footer-icon-img" src="${iconPhoneSrc}" alt="">{{ $companyPhone }}</div>
                                        <div class="footer-row"><img class="footer-icon-img" src="${iconEmailSrc}" alt="">{{ $companyEmail }}</div>
                                    </td>
                                    <td class="footer-center">
                                        {{ $companyGstin }}
                                    </td>
                                    <td class="footer-right">
                                        <div class="footer-row"><img class="footer-icon-img" src="${iconLocationSrc}" alt="">{{ $companyLocation }}</div>
                                        <div class="footer-row"><img class="footer-icon-img" src="${iconWebsiteSrc}" alt="">{{ $companyWebsite }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                `;

            let currentPage = createNewPage();
            let currentContent = currentPage.querySelector(".a4-content");
            const maxPageHeight = 880;

            function extractBlocks(node) {
                const blocks = [];
                Array.from(node.children).forEach(child => {
                    if (child.classList.contains("letter-body") || child.classList.contains("pdf-content")) {
                        blocks.push(...extractBlocks(child));
                    } else {
                        blocks.push(child);
                    }
                });
                return blocks;
            }

            let children = extractBlocks(raw);
            if (children.length === 0) {
                children = Array.from(raw.children);
            }

            children.forEach(el => {
                if (el.classList.contains("page-break")) {
                    if (currentContent.children.length > 0) {
                        currentPage = createNewPage();
                        currentContent = currentPage.querySelector(".a4-content");
                    }
                    return;
                }

                currentContent.appendChild(el);

                if (currentContent.offsetHeight > maxPageHeight && currentContent.children.length > 1) {
                    currentContent.removeChild(el);
                    currentPage = createNewPage();
                    currentContent = currentPage.querySelector(".a4-content");
                    currentContent.appendChild(el);
                }
            });

            Array.from(container.children).forEach(page => {
                const content = page.querySelector(".a4-content");
                if (!content || content.children.length === 0) {
                    page.remove();
                }
            });

            function createNewPage() {
                const page = document.createElement("div");
                page.className = "a4-page";
                page.innerHTML = `
                        <div class="a4-header">
                            <img src="${headerSrc}" alt="Header">
                        </div>
                        <div class="a4-content"></div>
                        ${ {!! json_encode(!($hide_footer ?? false)) !!} ? footerHtml : '' }
                    `;
                container.appendChild(page);
                return page;
            }

            function adjustScale() {
                const width = window.innerWidth;
                const pageEl = document.querySelector(".a4-page");
                if (!pageEl) return;

                const pageWidth = 794;
                if (width < pageWidth + 32) {
                    const scale = (width - 32) / pageWidth;
                    container.style.transform = `scale(${scale})`;
                    container.style.transformOrigin = "top center";

                    const origHeight = container.getBoundingClientRect().height / scale;
                    const lostHeight = (1 - scale) * origHeight;
                    container.style.marginBottom = `-${lostHeight}px`;
                } else {
                    container.style.transform = "";
                    container.style.transformOrigin = "";
                    container.style.marginBottom = "";
                }
            }

            setTimeout(adjustScale, 50);
            window.addEventListener("resize", adjustScale);
        });
    </script>
    @else
    <div class="pdf-header">
        <img src="{{ $headerSrc }}" alt="Header">
    </div>

    @if(!($hide_footer ?? false))
    <div class="pdf-footer">
        <div class="pdf-footer-strip">
            <img src="{{ $footerSrc }}" alt="Footer">
        </div>

        <div class="footer-contact">
            <table class="footer-contact-table">
                <tr>
                    <td class="footer-left">
                        <div class="footer-row"><img class="footer-icon-img" src="{{ $iconPhoneSrc }}" alt="">{{ $companyPhone }}</div>
                        <div class="footer-row"><img class="footer-icon-img" src="{{ $iconEmailSrc }}" alt="">{{ $companyEmail }}</div>
                    </td>

                    <td class="footer-center">
                        {{ $companyGstin }}
                    </td>

                    <td class="footer-right">
                        <div class="footer-row"><img class="footer-icon-img" src="{{ $iconLocationSrc }}" alt="">{{ $companyLocation }}</div>
                        <div class="footer-row"><img class="footer-icon-img" src="{{ $iconWebsiteSrc }}" alt="">{{ $companyWebsite }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    @endif

    <div class="pdf-content">
        @yield('content')
    </div>
    @endif
</body>

</html>