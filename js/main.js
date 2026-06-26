document.addEventListener("DOMContentLoaded", function() {
    const registrationForm = document.getElementById("registrationForm");
    if (!registrationForm) return;

    // تعطيل تحقق HTML5 الافتراضي
    registrationForm.setAttribute("novalidate", "");

    let currentStep = 1;
    const steps = registrationForm.querySelectorAll(".form-step");
    const stepIndicators = registrationForm.querySelectorAll(".step-indicator .step-item");

    // إظهار خطوة معينة
    function showStep(stepNumber) {
        steps.forEach(step => step.classList.remove("active"));
        document.getElementById(`step${stepNumber}`).classList.add("active");

        stepIndicators.forEach(indicator => indicator.classList.remove("active", "completed"));
        for (let i = 0; i < stepIndicators.length; i++) {
            if ((i + 1) < stepNumber) {
                stepIndicators[i].classList.add("completed");
            }
            if ((i + 1) === stepNumber) {
                stepIndicators[i].classList.add("active");
            }
        }
    }

    // ✅ التحقق من الحقول في خطوة معينة فقط
    function validateStep(stepNumber) {
        let isValid = true;
        const currentFormStep = document.getElementById(`step${stepNumber}`);
        currentFormStep.querySelectorAll("input[required], select[required]").forEach(input => {
            if (!input.value.trim()) {
                isValid = false;
                input.style.borderColor = "red";
            } else {
                input.style.borderColor = "#ccc";
            }
        });

        // تحقق كلمة المرور في الخطوة الأخيرة فقط
        if (stepNumber === steps.length) {
            const password = document.getElementById("password_reg");
            const confirmPassword = document.getElementById("confirm_password");
            if (password && confirmPassword && password.value !== confirmPassword.value) {
                isValid = false;
                confirmPassword.style.borderColor = "red";
            }
        }

        return isValid;
    }

    // زر التالي
    registrationForm.querySelectorAll(".next-step").forEach(button => {
        button.addEventListener("click", () => {
            if (validateStep(currentStep) && currentStep < steps.length) {
                currentStep++;
                showStep(currentStep);
            }
        });
    });

    // زر السابق
    registrationForm.querySelectorAll(".prev-step").forEach(button => {
        button.addEventListener("click", () => {
            if (currentStep > 1) {
                currentStep--;
                showStep(currentStep);
            }
        });
    });

    // ✅ الإرسال النهائي (يتحقق فقط من الخطوة الأخيرة)
    registrationForm.addEventListener("submit", function(e) {
        console.log("🚀 الفورم يحاول الإرسال من الخطوة الأخيرة...");
        let isValid = validateStep(currentStep);

        if (!isValid) {
            e.preventDefault(); // يمنع الإرسال فقط لو فيه خطأ
            alert("⚠️ يرجى تعبئة كل الحقول بشكل صحيح قبل التسجيل");
        } else {
            console.log("✅ الخطوة الأخيرة صحيحة، الفورم سيرسل البيانات الآن...");
            // 🚀 ما في preventDefault → البيانات تروح مباشرة للـ PHP
        }
    });

    // تهيئة أول خطوة
    showStep(currentStep);
});
