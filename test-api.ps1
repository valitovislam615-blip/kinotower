$base = "http://127.0.0.1:8000/api/v1"
$ok = 0; $fail = 0

function Call($m, $u, $b = $null, $t = $null) {
    $h = @{ Accept = "application/json" }
    if ($t) { $h.Authorization = "Bearer $t" }
    $p = @{ Method = $m; Uri = "$base$u"; Headers = $h; UseBasicParsing = $true }
    if ($b) { $p.Body = ($b | ConvertTo-Json); $p.ContentType = "application/json; charset=utf-8" }
    try {
        $r = Invoke-WebRequest @p
        $code = [int]$r.StatusCode; $txt = $r.Content
    } catch {
        $code = [int]$_.Exception.Response.StatusCode
        $txt = (New-Object IO.StreamReader($_.Exception.Response.GetResponseStream())).ReadToEnd()
    }
    [pscustomobject]@{ Code = $code; Body = $txt }
}

function Check($name, $res, $expected) {
    if ($res.Code -eq $expected) { $script:ok++; Write-Host ("OK   {0,-45} {1}" -f $name, $res.Code) -ForegroundColor Green }
    else { $script:fail++; Write-Host ("FAIL {0,-45} ожидали {1}, получили {2}" -f $name, $expected, $res.Code) -ForegroundColor Red; Write-Host "     $($res.Body.Substring(0, [Math]::Min(200, $res.Body.Length)))" -ForegroundColor DarkGray }
}

$em = "t$(Get-Random)@test.kz"
$reg = @{ fio = "Test User"; email = $em; password = "asdf1234"; birthday = "2006-04-15"; gender_id = 1 }

Write-Host "`n=== Открытые эндпоинты ===" -ForegroundColor Cyan
Check "GET /films"                    (Call GET "/films") 200
Check "GET /films?sortBy=rating"      (Call GET "/films?sortBy=rating&sortDir=desc&size=2") 200
Check "GET /films?category=1&country=1&search=a" (Call GET "/films?category=1&country=1&search=a") 200
Check "GET /films/1"                  (Call GET "/films/1") 200
Check "GET /films/9999 (404)"         (Call GET "/films/9999") 404
Check "GET /categories"               (Call GET "/categories") 200
Check "GET /countries"                (Call GET "/countries") 200
Check "GET /genders"                  (Call GET "/genders") 200
Check "GET /films/1/reviews"          (Call GET "/films/1/reviews") 200
Check "GET /films/9999/reviews (404)" (Call GET "/films/9999/reviews") 404

Write-Host "`n=== Авторизация ===" -ForegroundColor Cyan
$r = Call POST "/auth/signup" $reg
Check "POST /auth/signup"             $r 201
Check "POST /auth/signup дубль (422)" (Call POST "/auth/signup" $reg) 422
Check "POST /auth/signup пустой (422)" (Call POST "/auth/signup" @{}) 422
$r = Call POST "/auth/signin" @{ email = $em; password = "asdf1234" }
Check "POST /auth/signin"             $r 200
$j = $r.Body | ConvertFrom-Json; $T = $j.token; $id = $j.id
Check "POST /auth/signin неверный (401)" (Call POST "/auth/signin" @{ email = $em; password = "wrong123" }) 401
Check "POST /auth/signin пустой (422)"   (Call POST "/auth/signin" @{}) 422

Write-Host "`n=== Пользователь ===" -ForegroundColor Cyan
Check "GET /users/{id} без токена (401)" (Call GET "/users/$id") 401
Check "GET /users/{id}"               (Call GET "/users/$id" $null $T) 200
Check "PUT /users"                    (Call PUT "/users" @{ fio = "New Name"; email = $em; birthday = "2000-01-01"; gender_id = 2 } $T) 200
Check "PUT /users пустой (422)"       (Call PUT "/users" @{} $T) 422

Write-Host "`n=== Отзывы ===" -ForegroundColor Cyan
$r = Call POST "/users/$id/reviews" @{ film_id = 1; message = "Very Good!" } $T
Check "POST /users/{id}/reviews"      $r 201
$rid = ($r.Body | ConvertFrom-Json).id
Check "POST reviews пустой (422)"     (Call POST "/users/$id/reviews" @{} $T) 422
Check "POST reviews без токена (401)" (Call POST "/users/$id/reviews" @{ film_id = 1; message = "Very Good!" }) 401
Check "GET /users/{id}/reviews"       (Call GET "/users/$id/reviews" $null $T) 200
Check "GET /users/9999/reviews (404)" (Call GET "/users/9999/reviews" $null $T) 404
Check "DELETE review (204)"           (Call DELETE "/users/$id/reviews/$rid" $null $T) 204
Check "DELETE review 9999 (404)"      (Call DELETE "/users/$id/reviews/9999" $null $T) 404
Check "DELETE review user 9999 (404)" (Call DELETE "/users/9999/reviews/1" $null $T) 404

Write-Host "`n=== Оценки ===" -ForegroundColor Cyan
$r = Call POST "/users/$id/ratings" @{ film_id = 1; ball = 5 } $T
Check "POST /users/{id}/ratings"      $r 201
$gid = ($r.Body | ConvertFrom-Json).id
Check "POST ratings дубль (401)"      (Call POST "/users/$id/ratings" @{ film_id = 1; ball = 4 } $T) 401
Check "POST ratings ball=6 (422)"     (Call POST "/users/$id/ratings" @{ film_id = 1; ball = 6 } $T) 422
Check "POST ratings без токена (401)" (Call POST "/users/$id/ratings" @{ film_id = 1; ball = 5 }) 401
Check "GET /users/{id}/ratings"       (Call GET "/users/$id/ratings" $null $T) 200
Check "GET /users/9999/ratings (404)" (Call GET "/users/9999/ratings" $null $T) 404
Check "DELETE rating (204)"           (Call DELETE "/users/$id/ratings/$gid" $null $T) 204
Check "DELETE rating 9999 (404)"      (Call DELETE "/users/$id/ratings/9999" $null $T) 404
Check "DELETE rating user 9999 (404)" (Call DELETE "/users/9999/ratings/1" $null $T) 404

Write-Host "`n=== Выход и удаление ===" -ForegroundColor Cyan
Check "POST /auth/signout"            (Call POST "/auth/signout" $null $T) 200
Check "токен после signout (401)"     (Call GET "/users/$id" $null $T) 401
$r = Call POST "/auth/signin" @{ email = $em; password = "asdf1234" }
$T2 = ($r.Body | ConvertFrom-Json).token
Check "DELETE /users (204)"           (Call DELETE "/users" $null $T2) 204
Check "signin удалённого (401)"       (Call POST "/auth/signin" @{ email = $em; password = "asdf1234" }) 401

Write-Host "`nИтого: OK = $ok, FAIL = $fail" -ForegroundColor Yellow