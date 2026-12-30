import { useEffect, useState } from 'react';
import { shop } from '../services/shop';
import { orderError } from '../storefront/orders';

export default function useOtpRequest(path, setError) {
    const [resendAt, setResendAt] = useState(0);
    const [now, setNow] = useState(Date.now);
    const wait = Math.max(0, Math.ceil((resendAt - now) / 1000));

    useEffect(() => {
        if (!resendAt) return;
        const timer = setInterval(() => {
            setNow(Date.now());
            if (Date.now() >= resendAt) clearInterval(timer);
        }, 500);
        return () => clearInterval(timer);
    }, [resendAt]);

    function cooldown(seconds) {
        const start = Date.now();
        setNow(start);
        setResendAt(start + seconds * 1000);
    }

    async function requestOtp(data) {
        try {
            const result = await shop(path, { method: 'post', data });
            cooldown(30);
            if (result.sandbox) {
                setError('eSMS đang ở chế độ thử nghiệm. Bạn sẽ không nhận được SMS.');
                return false;
            }
            return true;
        } catch (error) {
            const seconds = Number(error.response?.headers['retry-after']);
            if (seconds > 0) cooldown(seconds);
            setError(orderError(error));
            return false;
        }
    }

    return { requestOtp, wait };
}
