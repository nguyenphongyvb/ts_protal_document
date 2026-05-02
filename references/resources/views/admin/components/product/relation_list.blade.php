@foreach ($relationPosts as $PostRelation)
    <tr>
        <td>
            <div class="form-check">
                <input type="checkbox" class="form-check-input relation-checkbox"
                    data-id_post="{{ $PostRelation->id_post }}" data-id_product="{{ $PostRelation->id_product }}" checked>
                <label class="form-check-label">
                    {{ $PostRelation->title }}
                </label>
            </div>
        </td>
    </tr>
@endforeach
