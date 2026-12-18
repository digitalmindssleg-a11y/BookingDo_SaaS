    @extends('admin.layout.default')

    @section('content')
        @include('admin.breadcrumb.breadcrumb')

        <div class="row">

            <div class="col-12">

                <div class="card border-0 box-shadow">

                    <div class="card-body">

                        <form action="{{ URL::to('/admin/blogs/update-' . $getblog->slug) }}" method="POST"
                            enctype="multipart/form-data">

                            @csrf

                            <div class="row">

                                <div class="form-group">

                                    <label class="form-label">{{ trans('labels.title') }}<span class="text-danger"> *

                                        </span></label>

                                    <div class="d-flex align-items-center gap-2">
                                        <input type="text" class="form-control" name="title" id="title"
                                            value="{{ $getblog->title }}" placeholder="{{ trans('labels.title') }}"
                                            required>
                                        @if (@helper::checkaddons('ai_settings'))
                                            {{-- AI Button: flex-shrink-0 zaroori hai taaki button chhota na ho --}}
                                            <button type="button" id="ai_btn"
                                                class="btn btn-sm btn-primary d-none flex-shrink-0"
                                                style="border-radius: 5px;" onclick="ai_generate()"
                                                tooltip="{{ trans('labels.ai_generate') }}">
                                                <i class="fa-solid fa-robot me-1"></i> {{ trans('labels.ai') }}
                                            </button>
                                        @endif
                                    </div>


                                </div>

                                <div class="form-group">

                                    <label class="form-label">{{ trans('labels.description') }}<span class="text-danger"> *

                                        </span></label>
                                    <textarea class="form-control" id="ckeditor" name="description" id="description" required>{!! $getblog->description !!}</textarea>


                                </div>

                                <div class="form-group">

                                    <label class="form-label">{{ trans('labels.image') }}<span class="text-danger"> *

                                        </span></label>

                                    <input type="file" class="form-control" name="image">
                                    <img src="{{ helper::image_path($getblog->image) }}"
                                        class="img-fluid rounded hw-50 mt-1" alt="">

                                </div>

                            </div>

                            <div class="form-group text-{{ session()->get('direction') == '2' ? 'start' : 'end' }} m-0">

                                <a href="{{ URL::to('admin/blogs') }}"
                                    class="btn btn-danger px-sm-4">{{ trans('labels.cancel') }}</a>

                                <button
                                    @if (env('Environment') == 'sendbox') type="button" onclick="myFunction()" @else type="submit" @endif
                                    class="btn btn-primary px-sm-4 {{ Auth::user()->type == 4 ? (helper::check_access('role_blogs', Auth::user()->role_id, Auth::user()->vendor_id, 'edit') == 1 ? '' : 'd-none') : '' }}">{{ trans('labels.save') }}</button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>
    @endsection
    @section('scripts')
        <script>
            @if (count($errors) > 0)
                @foreach ($errors->all() as $error)
                    toastr.error("{{ $error }}");
                @endforeach
            @endif
        </script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/ckeditor/4.12.1/ckeditor.js"></script>

        <script src="{{ url(env('ASSETPATHURL') . 'admin-assets/js/editor.js') }}"></script>
        <script>
            $(document).ready(function() {

                function toggleAiButton() {
                    var titleVal = $('#title').val();

                    if (titleVal && titleVal.trim() !== '') {
                        $('#ai_btn').removeClass('d-none');
                    } else {
                        $('#ai_btn').addClass('d-none');
                    }
                }

                toggleAiButton();

                $(document).on('input keyup change', '#title', function() {
                    toggleAiButton();
                });

            });

            function ai_generate() {
                let btn = $('#ai_btn');
                let originalHtml = btn.html();
                let title = $('#title').val();

                // 1. Loader Start: Disable button and show spinner
                btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');

                $.ajax({
                    url: "{{ url('admin/blogs/ai_blogs_generate') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        title: title
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#title').val(response.blog_title);
                            // 2. CKEditor ka data set karein
                            if (typeof CKEDITOR !== "undefined" && CKEDITOR.instances['ckeditor']) {
                                CKEDITOR.instances['ckeditor'].setData(response.blog_content);
                            } else {
                                // Agar CKEditor load nahi hua to normal textarea mein set karein
                                $('textarea[name="description"]').val(response.blog_content);
                            }
                            toastr.success("{{ trans('labels.blogs_content_generated_successfully') }}");
                        } else {
                            // Show specific error from backend (Invalid Key, 503, etc.)
                            toastr.error(response.message);
                        }
                    },
                    error: function(xhr) {
                        // Network or Request errors
                        toastr.error(
                            "{{ trans('labels.request_failed_please_check_your_internet_connection_or_API_setup') }}"
                        );
                    },
                    complete: function() {
                        // 2. Loader Stop: Reset button state whether success or error
                        btn.prop('disabled', false).html(originalHtml);
                    }
                });
            }
        </script>
    @endsection
