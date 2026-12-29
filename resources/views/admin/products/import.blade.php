@include('admin.top-header')

<div class="main-section">
    @include('admin.header')

    <style>
        .import-page { background: #f1f2f4; padding: 24px 28px; min-height: 100vh; color: #202223; font-size: 13.5px; }
        .import-page h1 { font-size: 20px; font-weight: 650; margin: 0; }
        .import-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
        .import-card { background: #fff; border: 1px solid #e3e5e8; border-radius: 12px; padding: 20px; margin-bottom: 16px; }
        .import-card h5 { font-size: 15px; font-weight: 650; margin: 0 0 6px; }
        .import-card p { color: #6d7175; margin-bottom: 12px; }
        .import-btn { display: inline-block; background: #303d89; color: #fff !important; border: 0; border-radius: 8px; padding: 8px 16px; font-weight: 600; margin: 0 6px 6px 0; cursor: pointer; }
        .import-btn.light { background: #f0f1fc; color: #303d89 !important; }
        .import-btn:disabled { opacity: .6; cursor: wait; }
        .import-card input[type=file] { display: block; margin-bottom: 10px; max-width: 100%; }
        .import-table { width: 100%; border-collapse: collapse; }
        .import-table th, .import-table td { border: 1px solid #e3e5e8; padding: 8px 10px; text-align: left; vertical-align: top; }
        .import-table th { background: #fafafa; }
        .import-scroll { overflow-x: auto; max-height: 420px; }
        .import-card summary { cursor: pointer; font-weight: 650; }
    </style>

    <div class="app-content content container-fluid">
        <div class="import-page">

            <div class="import-top">
                <h1>Add many products at once</h1>
                <a href="{{ route('admin.products.index') }}" class="import-btn light">Back to products</a>
            </div>

            {{-- Result of the last import --}}
            @if (session('importResult'))
                @php $result = session('importResult'); @endphp

                @if ($result['created'])
                    <div class="alert alert-success">
                        <strong>{{ $result['created'] }} {{ Str::plural('product', $result['created']) }} added.</strong>
                    </div>
                @endif

                @if ($result['errors'])
                    <div class="import-card" style="border-color:#f3b9b9">
                        <h5 style="color:#b22222">{{ count($result['errors']) }} {{ Str::plural('row', count($result['errors'])) }} not added</h5>
                        <p>Fix these rows in your file and import it again. Products already added will be skipped, so nothing gets duplicated.</p>
                        <div class="import-scroll">
                            <table class="import-table">
                                <tr><th>Row in file</th><th>Product</th><th>What is wrong</th></tr>
                                @foreach ($result['errors'] as $error)
                                    <tr>
                                        <td>{{ $error['row'] }}</td>
                                        <td>{{ $error['name'] ?: '-' }}</td>
                                        <td>{{ $error['message'] }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    </div>
                @elseif (!$result['created'])
                    <div class="alert alert-warning">The file has no product rows.</div>
                @endif
            @endif

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="import-card">
                <h5>Step 1: Download the files</h5>
                <p>The <b>sample file</b> is the sheet you will fill. The other files list the names already saved in your store. Copy names from them exactly. If a name is missing, add it in the admin panel first.</p>
                <a href="{{ route('admin.products.import.sample') }}" class="import-btn">Download sample file</a><br>
                @foreach (['categories', 'attributes', 'brands', 'tax-classes', 'occasions', 'collections'] as $type)
                    <a href="{{ route('admin.products.reference', $type) }}" class="import-btn light">{{ Str::headline($type) }} list</a>
                @endforeach
            </div>

            <div class="import-card">
                <h5>Step 2: Fill the sheet</h5>
                <p>Open the sample file in Excel. Keep the first line (headings) as it is. Write one product on each line, delete the sample product, then save as <b>CSV UTF-8</b>.</p>

                <details>
                    <summary>What to write in each column</summary>
                    <div class="import-scroll" style="margin-top:10px">
                        <table class="import-table">
                            <tr><th>Column</th><th>What to write</th><th>Example</th></tr>
                            @foreach ([
                                ['name', 'Product name (required)', 'Brass Water Jug'],
                                ['category', 'Name from the Categories list (required)', 'Drinkware & Copperware'],
                                ['mrp', 'Price before discount (required unless price_type is range)', '1000'],
                                ['sub_category, brand, tax_class', 'Name from the matching list', 'Water Bottles'],
                                ['sku', 'Your product code, different for every product', 'SKU-001'],
                                ['slug', 'Web address name. Leave blank to create it automatically', 'brass-water-jug'],
                                ['discount_type, discount', 'amount or percentage, then the discount', 'percentage, 10'],
                                ['price_type, price_tiers', 'For quantity pricing write range, then the ranges', '1-10:200|11-50:190|51-:180'],
                                ['stock, min_qty', 'Quantity in stock and minimum order', '25, 1'],
                                ['weight, length, width, height', 'Grams, then centimetres. Numbers only', '750'],
                                ['short_description, material_craft, size_dimensions, care_instructions, shipping_delivery, returns_exchange', 'Text. Use | to make separate points', 'Wipe with dry cloth|Do not soak'],
                                ['specifications', 'Label:Value pairs', 'Material:Brass|Height:6 in'],
                                ['attributes', 'Names from the Attributes list', 'Color:Red,Blue|Size:S,M'],
                                ['addons', 'Name:Description:Price', 'Gift Wrap:Nice box:50'],
                                ['images', 'Image file names from your ZIP. The first is the main image', 'jug-1.jpg|jug-2.jpg'],
                                ['occasions, collections', 'Names from the matching list', 'Wedding|Diwali'],
                                ['capacity, delivery_time', 'Short text', '1.5 L, 2-4 days'],
                                ['meta_title, meta_description', 'Text for search engines', 'Buy Brass Water Jug'],
                                ['status', '1 to show on the website, 0 to hide', '1'],
                            ] as [$column, $help, $example])
                                <tr><td><code>{{ $column }}</code></td><td>{{ $help }}</td><td>{{ $example }}</td></tr>
                            @endforeach
                        </table>
                    </div>
                </details>
            </div>

            <div class="import-card">
                <h5>Step 3: Upload product images</h5>
                <p>Put all images (JPG, PNG or WEBP) into one ZIP file. Names must match the <code>images</code> column. Maximum size: <b>{{ ini_get('upload_max_filesize') }}</b>. Skip this step if your products have no images.</p>
                <form action="{{ route('admin.products.images.upload') }}" method="POST" enctype="multipart/form-data" class="import-form">
                    @csrf
                    <input type="file" name="zip_file" accept=".zip" required>
                    <button type="submit" class="import-btn">Upload images</button>
                </form>
            </div>

            <div class="import-card">
                <h5>Step 4: Import the sheet</h5>
                <p>Choose your saved CSV file. Try 2 or 3 products first, then add the rest (about 200 at a time). Do not close the page while it is working.</p>
                <form action="{{ route('admin.products.import.store') }}" method="POST" enctype="multipart/form-data" class="import-form">
                    @csrf
                    <input type="file" name="file" accept=".csv" required>
                    <button type="submit" class="import-btn">Import products</button>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.import-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button');
            button.disabled = true;
            button.textContent = 'Please wait...';
        });
    });
</script>

@include('admin.footer')