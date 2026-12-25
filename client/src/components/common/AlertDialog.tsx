'use client';
import React from 'react';

import { Button } from '@/components';
import { BUTTON_VARIANT, COLOR_VARIANT } from '@/constants';
import { useGlobalStore } from '@/stores';

const AlertDialog = () => {
    // store
    const alertDialogs = useGlobalStore(state => state.alertDialogs);

    // state
    const currentDialog = alertDialogs[0] || null;

    if (!currentDialog || !currentDialog.isOpen || !currentDialog.config)
        return <></>;

    return (
        <div
            onClick={currentDialog.onCancel}
            className="fixed z-50 top-0 left-0 w-full h-dvh bg-black/50"
        >
            <div
                onClick={e => e.stopPropagation()}
                className="absolute top-10 left-1/2 -translate-x-1/2 max-h-[calc(100dvh-80px)] max-w-[500px] w-[calc(100%-40px)] overflow-y-auto bg-white rounded-xl"
            >
                <div className="px-5 pt-12 pb-[calc(3rem+env(safe-area-inset-bottom,0px))]">
                    <div className="mb-7 px-5 py-2 w-full text-2xl font-bold text-center">
                        {currentDialog.config.title}
                    </div>

                    <div className="flex flex-col gap-y-7">
                        <div className="flex flex-col gap-y-4">
                            {currentDialog.config.message.map((v, idx) => (
                                <p
                                    key={idx}
                                    className="text-center whitespace-pre-wrap"
                                >
                                    {v}
                                </p>
                            ))}
                            {currentDialog.config.alertMessage && (
                                <span className="text-center text-alert-main">
                                    {currentDialog.config.alertMessage}
                                </span>
                            )}
                        </div>
                        <div className="mx-auto max-w-[320px] w-full flex gap-x-6">
                            <Button
                                colorVariant={COLOR_VARIANT.GRAY}
                                variant={BUTTON_VARIANT.OUTLINED}
                                onClick={currentDialog.onCancel}
                            >
                                キャンセル
                            </Button>
                            <Button
                                onClick={currentDialog.onAction}
                                colorVariant={COLOR_VARIANT.ALERT}
                            >
                                {currentDialog.config.actionButtonText}
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};

export default AlertDialog;
