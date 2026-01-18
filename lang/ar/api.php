<?php

return [
    // عام
    'success' => 'تمت العملية بنجاح',
    'error' => 'حدث خطأ',
    'not_found' => 'العنصر غير موجود',
    'unauthorized' => 'غير مصرح',
    'validation_error' => 'خطأ في التحقق',

    // المستخدمين
    'users' => [
        'created' => 'تم إنشاء المستخدم بنجاح',
        'updated' => 'تم تحديث المستخدم بنجاح',
        'deleted' => 'تم حذف المستخدم بنجاح',
        'has_orders' => 'لا يمكن حذف مستخدم لديه طلبات سابقة',
        'not_found' => 'المستخدم غير موجود',
        'creation_failed' => 'فشل إنشاء الطلب',
        'retrieved' => 'تم جلب قائمة المستخدمين',
    ],

    // الطلبات
    'orders' => [
        'created' => 'تم إنشاء الطلب بنجاح',
        'updated' => 'تم تحديث الطلب بنجاح',
        'deleted' => 'تم حذف الطلب بنجاح',
        'status_changed' => 'تم تغيير حالة الطلب من :old_status إلى :new_status',
        'number_exists' => 'رقم الطلب موجود مسبقاً',
        'not_found' => 'الطلب غير موجود',
        'same_status' => 'حالة الطلب الحالية هي نفس الحالة المطلوبة',

        'logs_retrieved' => 'تم جلب سجل الطلب',
    ],

    // حالات الطلبات
    'status' => [
        'new' => 'جديد',
        'processing' => 'قيد التنفيذ',
        'cancelled' => 'ملغي',
        'completed' => 'مكتمل',
    ],

    // اتصل بنا
    'contacts' => [
        'sent' => 'تم إرسال الرسالة بنجاح',
        'marked_read' => 'تم تحديد الرسالة كمقروءة',
        'deleted' => 'تم حذف الرسالة',
    ],

    // الإحصائيات
    'stats' => [
        'total_users' => 'إجمالي المستخدمين',
        'total_orders' => 'إجمالي الطلبات',
        'pending_orders' => 'الطلبات المعلقة',
        'completed_orders' => 'الطلبات المكتملة',
        'new_contacts' => 'الرسائل الجديدة',
    ],

    // الحقول
    'fields' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'phone' => 'رقم الهاتف',
        'message' => 'الرسالة',
        'password' => 'كلمة المرور',
        'status' => 'الحالة',
        'amount' => 'المبلغ',
        'description' => 'الوصف',
        'address' => 'العنوان',
        'city' => 'المدينة',
    ],
    'emails'=> [
     'sent_success' => '✅ تم إرسال الإيميل بنجاح إلى :email',
    'sent_success_bulk' => '✅ تم إرسال :count إيميل بنجاح',
    'no_email' => '❌ المستخدم ليس لديه بريد إلكتروني',
    'sending_failed' => '❌ فشل إرسال الإيميل: :error',
    'bulk_sent_summary' => 'تم إرسال :sent من أصل :total إيميل',
    ],
    'admins' => [
    'created' => 'تم إنشاء الأدمين بنجاح',
    'updated' => 'تم تحديث الأدمين بنجاح',
    'deleted' => 'تم حذف الأدمين بنجاح',
    'not_found' => 'الأدمين غير موجود',
    'has_activities' => 'لا يمكن حذف أدمين لديه أنشطة في النظام',
    'role added successfuly'=>'تم اضافة الدور بنجاح',
    'delete rule from admin'=>'تم ازالة الدور من الأدمن',
    'retrieved' => 'تم جلب قائمة الأدمنز',

],
'roles' => [
        'created' => 'تم إنشاء الدور بنجاح',
        'created_with_permissions' => 'تم إنشاء الدور مع الصلاحيات المحددة',
        'created_with_all_permissions' => 'تم إنشاء الدور مع جميع الصلاحيات',
        'creation_failed' => 'فشل إنشاء الدور',

        'retrieved' => 'تم جلب بيانات الدور',
        'retrieved_all' => 'تم جلب جميع الأدوار',

        'updated' => 'تم تحديث الدور بنجاح',
        'permissions_updated' => 'تم تحديث صلاحيات الدور',
        'permissions_modified' => 'تم تعديل صلاحيات الدور',
        'update_failed' => 'فشل تحديث الدور',

        'deleted' => 'تم حذف الدور بنجاح',
        'deletion_failed' => 'فشل حذف الدور',

        'not_found' => 'الدور غير موجود',
    ],
    'permissions' => [
        'retrieved' => 'تم جلب الصلاحيات بنجاح',
    ],
    'success' => 'تمت العملية بنجاح',
    'error' => 'حدث خطأ',
    'validation_error' => 'خطأ في التحقق',
    'unauthorized' => 'غير مصرح',
];
