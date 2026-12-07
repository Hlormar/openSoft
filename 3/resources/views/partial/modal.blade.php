<div class="modal fade" id="fractionModal" tabindex="-1"
     aria-labelledby="modalLabel">

    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="modalLabel"></h5>

                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>

            <div class="modal-body">

                <img src="" id="modalImg"
                     class="img-fluid mb-3" alt="">

                <p>
                    <span id="modalPopover"
                          data-bs-toggle="popover"
                          data-bs-trigger="hover">
                    </span>
                </p>

                <p id="modalDescr"></p>

                <button type="button" class="btn btn-primary"
                        onclick="showToast()">
                    <i class="fas fa-download"></i> Загрузить
                </button>

                <a href="#" id="editFractionBtn" class="btn btn-warning d-none">
                    Редактировать
                </a>

                <form
                    id="deleteFractionForm"
                    method="POST"
                    action="#"
                    class="d-none"
                    data-url-template="{{ route('fractions.destroy', ['fraction' => '__ID__']) }}"
                >
                    @csrf
                    @method('DELETE')

                    <button id="deleteFractionBtn" type="submit" class="btn btn-danger">
                        Удалить
                    </button>
                </form>

                <hr class="my-4">

                <h6 class="mb-3">Комментарии</h6>

                <div id="modalComments" class="mb-3"
                     data-delete-url-template="{{ route('comments.destroy', ['comment' => '__ID__']) }}">
                    <p id="noComments" class="text-muted mb-0">Комментариев пока нет.</p>
                </div>

                <div id="commentError" class="alert alert-danger d-none py-2"></div>

                <form
                    id="commentForm"
                    method="POST"
                    action="#"
                    class="d-none"
                    data-url-template="{{ route('comments.store', ['fraction' => '__ID__']) }}"
                >
                    @csrf

                    <div class="mb-2">
                        <textarea name="content" class="form-control" rows="3"
                                  maxlength="2000" required
                                  placeholder="Оставьте комментарий..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">
                        Отправить
                    </button>
                </form>

                <!--<p id="commentGuest" class="text-muted d-none mb-0">
                    <a href="{{ route('login') }}">Войдите</a>, чтобы оставить комментарий.
                </p>-->

            </div>
        </div>
    </div>
</div>