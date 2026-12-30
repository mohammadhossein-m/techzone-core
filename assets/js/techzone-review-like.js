jQuery(document).ready(function ($) {
  // گوش دادن به کلیک روی دکمه لایک
  $(document).on("click", ".techzone-like-btn", function (e) {
    e.preventDefault();

    var $btn = $(this);
    var reviewId = $btn.data("review-id");
    var $msg = $btn.siblings(".techzone-like-message");
    var $countSpan = $btn.find(".like-count");
    var $textSpan = $btn.find(".like-btn-text");

    // اگر دکمه از قبل غیرفعال شده بود کاری نکن
    if ($btn.prop("disabled") || $btn.hasClass("disabled")) {
      return;
    }

    // قفل کردن دکمه حین ارسال درخواست
    $btn.prop("disabled", true).addClass("disabled").css("opacity", "0.6");
    $msg.text("در حال ثبت...").css("color", "#666");

    // ارسال درخواست Ajax به وردپرس
    $.ajax({
      url: techzoneReviewAjax.ajax_url,
      type: "POST",
      data: {
        action: "techzone_like_review",
        review_id: reviewId,
        security: techzoneReviewAjax.nonce,
      },
      success: function (response) {
        if (response.success) {
          // آپدیت عدد لایک
          $countSpan.text(response.data.new_likes);

          // تغییر متن دکمه به حالت پسندیده شده
          if ($textSpan.length) {
            $textSpan.text("شما قبلاً این بررسی را پسندیده‌اید");
          }

          $msg.text(response.data.message).css("color", "#2e7d32");
          // دکمه قفل می‌ماند
          $btn.css("cursor", "not-allowed");
        } else {
          $msg
            .text(response.data.message || "خطایی رخ داد!")
            .css("color", "#d32f2f");

          // اگر ارور این بود که قبلاً رای داده، دکمه همچنان قفل بماند؛ در غیر این صورت باز شود
          if (
            response.data &&
            response.data.message &&
            response.data.message.indexOf("قبلاً") !== -1
          ) {
            $btn.css("cursor", "not-allowed");
          } else {
            $btn
              .prop("disabled", false)
              .removeClass("disabled")
              .css("opacity", "1");
          }
        }
      },
      error: function () {
        $msg.text("ارتباط با سرور برقرار نشد.").css("color", "#d32f2f");
        $btn
          .prop("disabled", false)
          .removeClass("disabled")
          .css("opacity", "1");
      },
    });
  });
});
