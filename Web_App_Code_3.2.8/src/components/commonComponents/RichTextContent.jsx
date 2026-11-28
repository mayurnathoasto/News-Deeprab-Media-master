"use client";
import React from "react";
import { noTranslateProps } from "@/utils/helpers";

const RichTextContent = ({ content }) => {
    const keepOriginal = noTranslateProps(content);
    return (
        <div
            className={`rich-text-content${keepOriginal.translate ? " notranslate" : ""}`}
            {...keepOriginal}
        >
            <div
                dangerouslySetInnerHTML={{
                    __html: content || "",
                }}
            />
        </div>
    );
};

export default RichTextContent;
