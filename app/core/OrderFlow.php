<?php
final class OrderFlow {
    const STATES = ['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','packing'=>'Đang đóng gói',
        'shipping'=>'Đang giao hàng','delivery_failed'=>'Giao hàng thất bại','returning'=>'Đang hoàn hàng',
        'returned'=>'Đã hoàn hàng','delivered'=>'Giao thành công','completed'=>'Hoàn tất','cancelled'=>'Đã hủy'];
    const NEXT = ['pending'=>['confirmed','cancelled'],'confirmed'=>['packing','cancelled'],
        'packing'=>['shipping','cancelled'],'shipping'=>['delivered','delivery_failed'],
        'delivery_failed'=>['shipping','returning'],'returning'=>['returned'],'delivered'=>['completed']];
    const FAIL = ['refused'=>'Khách từ chối nhận hàng','unreachable'=>'Không liên hệ được','later'=>'Khách hẹn giao lại',
        'address'=>'Sai địa chỉ','absent'=>'Khách vắng mặt','fake'=>'Nghi đặt hàng giả','damage'=>'Hàng hư hỏng',
        'store'=>'Lỗi cửa hàng','carrier'=>'Lỗi vận chuyển','other'=>'Lý do khác'];
    const CANCEL = ['request'=>'Khách yêu cầu hủy','mistake'=>'Khách đặt nhầm','changed'=>'Khách đổi ý đã xác minh',
        'address'=>'Sai thông tin','stock'=>'Cửa hàng hết hàng','damage'=>'Lỗi sản phẩm','store'=>'Lỗi cửa hàng',
        'system'=>'Lỗi hệ thống','payment'=>'Thanh toán thất bại','duplicate'=>'Đơn trùng','other'=>'Lý do khác'];
    const ITEM = ['ok'=>'Nguyên vẹn, bán lại','damaged'=>'Hư hỏng','lost'=>'Không thể bán lại','custom'=>'Đã khắc tên','hold'=>'Chờ kiểm tra'];
    static function phone($raw) {
        $s=preg_replace('/[ .()-]/','',trim($raw));
        $s=preg_replace('/^\+84/','0',$s);
        return preg_match('/^0(?:3[2-9]|5[25689]|7[06789]|8[1-9]|9[0-46-9])\d{7}$/D',$s) ? $s : '';
    }
    static function violations($o,$f) {
        if (!$o['user_id'] || $o['payment_status']!=='unpaid' || $o['payment_method']!=='COD') return [];
        if (in_array($o['status'],['pending','confirmed','packing'],true)) return ['intentional_fake'=>'Đặt hàng giả đã xác minh'];
        if ($o['status']!=='delivery_failed') return [];
        return match($f['failure']??''){
            'refused'=>['reject_no_reason'=>'Từ chối không chính đáng'],
            'fake'=>['intentional_fake'=>'Đặt hàng giả đã xác minh'],default=>[]};
    }
}
