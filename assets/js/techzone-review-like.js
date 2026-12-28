jQuery(document).ready(function ($) {
  // گوش دادن به کلیک روی دکمه لایک
  $(document).on("click", ".techzone-like-btn", function (e) {
    e.preventDefault();

    var $btn = $(this);
    var reviewId = $btn.data("review-id");
    var $msg = $btn.siblings(".techzone-like-message");
    var $countSpan = $btn.find(".like-count");

    // اگر دکمه قبلاً کلیک شده و غیرفعاله، دوباره کاری نکن
    if ($btn.hasClass("disabled")) {
      return;
    }

    // دکمه رو حین ارسال غیرفعال می‌کنیم که کاربر تندتند کلیک نکنه
    $btn.addClass("disabled").css("opacity", "0.6");
    $msg.text("در حال ثبت...").css("color", "#666");

    // ارسال درخواست Ajax به وردپرس
    $.ajax({
      url: techzoneReviewAjax.ajax_url, // آدرس پستچی وردپرس
      type: "POST",
      data: {
        action: "techzone_like_review", // همون نام اکشنی که در PHP تعریف کردیم
        review_id: reviewId, // شناسه بررسی
        security: techzoneReviewAjax.nonce, // رمز امنیتی
      },
      success: function (response) {
        if (response.success) {
          // عدد جدید رو بدون رفرش در صفحه آپدیت می‌کنیم
          $countSpan.text(response.data.new_likes);
          $msg.text(response.data.message).css("color", "#2e7d32");
        } else {
          $msg
            .text(response.data.message || "خطایی رخ داد!")
            .css("color", "#d32f2f");
          $btn.removeClass("disabled").css("opacity", "1");
        }
      },
      error: function () {
        $msg.text("ارتباط با سرور برقرار نشد.").css("color", "#d32f2f");
        $btn.removeClass("disabled").css("opacity", "1");
      },
    });
  });
});
