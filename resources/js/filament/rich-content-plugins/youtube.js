import { Node, mergeAttributes } from '@tiptap/core';

const VideoEmbed = Node.create({
    name: 'youtube', // 與現有內容保持相同節點名稱，兼容舊資料
    group: 'block',
    atom: true,
    selectable: true,

    addAttributes() {
        return {
            src: { default: null },
            width: { default: 640 },
            height: { default: 360 },
            allowfullscreen: { default: 'true' },
            referrerpolicy: { default: 'strict-origin-when-cross-origin' },
            allow: {
                default:
                    'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share',
            },
            frameborder: { default: '0' },
        };
    },

    parseHTML() {
        return [{ tag: 'iframe[src]' }];
    },

    renderHTML({ HTMLAttributes }) {
        return [
            'iframe',
            mergeAttributes(
                {
                    allowfullscreen: 'true',
                    frameborder: '0',
                    referrerpolicy: 'strict-origin-when-cross-origin',
                },
                HTMLAttributes,
            ),
        ];
    },

    addCommands() {
        return {
            setYoutubeVideo:
                (options) =>
                ({ commands }) =>
                    commands.insertContent({
                        type: this.name,
                        attrs: options,
                    }),
        };
    },
});

export default VideoEmbed;
