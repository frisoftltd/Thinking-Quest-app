<?php
/**
 * 0.11.0: strings for assets/src/learner/comms.js (Messages, "Ask your teacher", the teacher
 * inbox and Discussions). Kids wording on the learner side: "Ask your teacher", "Your teacher
 * replied", "Waiting for your teacher", "Share with your class".
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CommsStrings {

	/**
	 * @return array<string, string>
	 */
	public static function all() {
		return array(
			// Learner: Messages.
			'title'            => __( 'Messages', 'tangnest-thinking-quest' ),
			'eyebrow'          => __( 'Talk with your teacher', 'tangnest-thinking-quest' ),
			'intro'            => __( 'Your questions to your teacher about your work. Reading or sending a message never changes your work.', 'tangnest-thinking-quest' ),
			'treeLabel'        => __( 'My conversations', 'tangnest-thinking-quest' ),
			'chapter'          => __( 'Chapter', 'tangnest-thinking-quest' ),
			'cat_activities'   => __( 'My activities', 'tangnest-thinking-quest' ),
			'cat_project'      => __( 'My project', 'tangnest-thinking-quest' ),
			'cat_general'      => __( 'Other questions', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'activityN'        => __( 'Activity %s', 'tangnest-thinking-quest' ),
			/* translators: 1: activity number, 2: activity title. */
			'activityNamed'    => __( 'Activity %1$s: %2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: stage number. */
			'stageN'           => __( 'Project stage %s', 'tangnest-thinking-quest' ),
			/* translators: 1: stage number, 2: stage name. */
			'stageNamed'       => __( 'Stage %1$s: %2$s', 'tangnest-thinking-quest' ),
			'step_predict'     => __( 'Predict', 'tangnest-thinking-quest' ),
			'step_test'        => __( 'Test my prediction', 'tangnest-thinking-quest' ),
			'step_check'       => __( 'Check my understanding', 'tangnest-thinking-quest' ),
			'stageWork'        => __( 'This stage', 'tangnest-thinking-quest' ),
			'general'          => __( 'A question', 'tangnest-thinking-quest' ),
			'emptyTitle'       => __( 'No messages yet', 'tangnest-thinking-quest' ),
			'empty'            => __( 'Stuck or curious? Press "Ask your teacher" on an activity step or a project stage. Your conversations will appear here.', 'tangnest-thinking-quest' ),
			'previewEmpty'     => __( 'This is a preview. A learner sees their conversations with the teacher here. Nothing can be sent from the preview.', 'tangnest-thinking-quest' ),
			'pick'             => __( 'Choose a conversation to read it.', 'tangnest-thinking-quest' ),
			'backAll'          => __( '← All my messages', 'tangnest-thinking-quest' ),
			'goWork'           => __( 'Go to my work', 'tangnest-thinking-quest' ),
			'private'          => __( 'Only you and your teachers can read this conversation.', 'tangnest-thinking-quest' ),
			'ask'              => __( 'Ask your teacher', 'tangnest-thinking-quest' ),
			'yourTeacher'      => __( 'Your teacher', 'tangnest-thinking-quest' ),
			'you'              => __( 'You', 'tangnest-thinking-quest' ),
			'youPrefix'        => __( 'You:', 'tangnest-thinking-quest' ),
			'noneYet'          => __( 'No messages yet. Write your question below and press Send.', 'tangnest-thinking-quest' ),
			'replyLabel'       => __( 'Your message to your teacher', 'tangnest-thinking-quest' ),
			'conversation'     => __( 'Conversation', 'tangnest-thinking-quest' ),
			/* translators: %d: number of new items. */
			'nNew'             => __( '%d new', 'tangnest-thinking-quest' ),
			// The chat.
			'send'             => __( 'Send', 'tangnest-thinking-quest' ),
			'clear'            => __( 'Clear', 'tangnest-thinking-quest' ),
			'sending'          => __( 'Sending…', 'tangnest-thinking-quest' ),
			'sent'             => __( 'Sent.', 'tangnest-thinking-quest' ),
			'sendFailed'       => __( 'This was not sent. Please try again.', 'tangnest-thinking-quest' ),
			'writeFirst'       => __( 'Write your message first.', 'tangnest-thinking-quest' ),
			/* translators: %s: maximum characters. */
			'tooLong'          => __( 'This is too long. Keep it under %s characters.', 'tangnest-thinking-quest' ),
			/* translators: 1: characters typed, 2: maximum. */
			'chars'            => __( '%1$s / %2$s characters', 'tangnest-thinking-quest' ),
			'older'            => __( 'Show older messages', 'tangnest-thinking-quest' ),
			'loading'          => __( 'Loading…', 'tangnest-thinking-quest' ),
			'loadFailed'       => __( 'This could not be loaded. Please try again.', 'tangnest-thinking-quest' ),
			'signIn'           => __( 'Please log in again.', 'tangnest-thinking-quest' ),
			'gone'             => __( 'You cannot open this conversation.', 'tangnest-thinking-quest' ),
			'retry'            => __( 'Try again', 'tangnest-thinking-quest' ),
			'readOnly'         => __( 'Preview: messages cannot be sent here.', 'tangnest-thinking-quest' ),
			'close'            => __( 'Close', 'tangnest-thinking-quest' ),
			// Teacher: inbox.
			'tTitle'           => __( 'Messages', 'tangnest-thinking-quest' ),
			'tEyebrow'         => __( 'Communication', 'tangnest-thinking-quest' ),
			'tIntro'           => __( 'Private conversations with learners about their work, unread first. Replying never changes a review.', 'tangnest-thinking-quest' ),
			'tEmpty'           => __( 'No messages yet. Learners can ask you from any activity step or project stage.', 'tangnest-thinking-quest' ),
			'tEmptyFilter'     => __( 'No conversation matches these filters.', 'tangnest-thinking-quest' ),
			'filterLearner'    => __( 'Learner', 'tangnest-thinking-quest' ),
			'filterWork'       => __( 'Activity or stage', 'tangnest-thinking-quest' ),
			'allLearners'      => __( 'All learners', 'tangnest-thinking-quest' ),
			'allWork'          => __( 'All activities and stages', 'tangnest-thinking-quest' ),
			'backInbox'        => __( '← Back to the inbox', 'tangnest-thinking-quest' ),
			/* translators: %s: learner's name. */
			'withLearner'      => __( 'Conversation with %s', 'tangnest-thinking-quest' ),
			'tNoneYet'         => __( 'No messages yet. Write the first one below.', 'tangnest-thinking-quest' ),
			'tReplyLabel'      => __( 'Your message to the learner', 'tangnest-thinking-quest' ),
			'tPanelTitle'      => __( 'Message the learner', 'tangnest-thinking-quest' ),
			'learnerWork'      => __( 'Learner\'s work (read-only)', 'tangnest-thinking-quest' ),
			'workOther'        => __( 'This work is in another chapter.', 'tangnest-thinking-quest' ),
			'openChapter'      => __( 'Open it in its chapter', 'tangnest-thinking-quest' ),
			'notSent'          => __( 'The learner has not sent this work yet.', 'tangnest-thinking-quest' ),
			'teacherLabel'     => __( 'Teacher', 'tangnest-thinking-quest' ),
			'learnerLabel'     => __( 'Learner', 'tangnest-thinking-quest' ),
			'message'          => __( 'Message', 'tangnest-thinking-quest' ),
			/* translators: %s: learner's name. */
			'messageAria'      => __( 'Message %s about this step', 'tangnest-thinking-quest' ),
			'clearFirst'       => __( 'Send or clear your message first.', 'tangnest-thinking-quest' ),
			'cardMessages'     => __( 'Messages', 'tangnest-thinking-quest' ),
			'cardUnread'       => __( 'unread', 'tangnest-thinking-quest' ),
			'cardOpenMessages' => __( 'Open messages →', 'tangnest-thinking-quest' ),
			'cardDiscussions'  => __( 'Discussions', 'tangnest-thinking-quest' ),
			'cardWaiting'      => __( 'posts waiting', 'tangnest-thinking-quest' ),
			'cardOpenDiscussions' => __( 'Open discussions →', 'tangnest-thinking-quest' ),
			// Discussions (learner).
			'dTitle'           => __( 'Discussions', 'tangnest-thinking-quest' ),
			'dEyebrow'         => __( 'Share with your class', 'tangnest-thinking-quest' ),
			'dIntro'           => __( 'Posts from your class. Your teacher checks every new post before the class can see it.', 'tangnest-thinking-quest' ),
			'dEmpty'           => __( 'No posts yet. Be the first to share something with your class!', 'tangnest-thinking-quest' ),
			'dEmptyTitle'      => __( 'No posts to show', 'tangnest-thinking-quest' ),
			'dPreviewEmpty'    => __( 'This is a preview. A learner sees the class posts here and can share a new post. Nothing can be posted from the preview.', 'tangnest-thinking-quest' ),
			'dNone'            => __( 'There are no class discussions for your courses yet.', 'tangnest-thinking-quest' ),
			'course'           => __( 'Course', 'tangnest-thinking-quest' ),
			'newPost'          => __( 'New post', 'tangnest-thinking-quest' ),
			'postTitle'        => __( 'Title', 'tangnest-thinking-quest' ),
			'postBody'         => __( 'Your post', 'tangnest-thinking-quest' ),
			'postNote'         => __( 'Your teacher will check your post before the class sees it. Do not share answers, grades or personal details.', 'tangnest-thinking-quest' ),
			'share'            => __( 'Share with your class', 'tangnest-thinking-quest' ),
			'cancel'           => __( 'Cancel', 'tangnest-thinking-quest' ),
			'noTitle'          => __( 'Give your post a title.', 'tangnest-thinking-quest' ),
			'noBody'           => __( 'Write your post first.', 'tangnest-thinking-quest' ),
			'posted'           => __( 'Your post was sent. It is waiting for your teacher.', 'tangnest-thinking-quest' ),
			'postedNow'        => __( 'Your post is now shared with the class.', 'tangnest-thinking-quest' ),
			'waiting'          => __( 'Waiting for your teacher', 'tangnest-thinking-quest' ),
			'teacherTag'       => __( 'Teacher', 'tangnest-thinking-quest' ),
			'reply'            => __( 'Reply', 'tangnest-thinking-quest' ),
			'replyPostLabel'   => __( 'Your reply', 'tangnest-thinking-quest' ),
			'replied'          => __( 'Your reply was added.', 'tangnest-thinking-quest' ),
			'oneReply'         => __( '1 reply', 'tangnest-thinking-quest' ),
			/* translators: %s: number of replies. */
			'nReplies'         => __( '%s replies', 'tangnest-thinking-quest' ),
			// Discussions (teacher).
			'tdTitle'          => __( 'Discussions', 'tangnest-thinking-quest' ),
			'tdEyebrow'        => __( 'Communication', 'tangnest-thinking-quest' ),
			'tdIntro'          => __( 'Learners\' posts wait here until you approve them. Your own posts are shared at once.', 'tangnest-thinking-quest' ),
			'tabsLabel'        => __( 'Posts by status', 'tangnest-thinking-quest' ),
			'tab_pending'      => __( 'Waiting', 'tangnest-thinking-quest' ),
			'tab_approved'     => __( 'Published', 'tangnest-thinking-quest' ),
			'tab_hidden'       => __( 'Hidden', 'tangnest-thinking-quest' ),
			'empty_pending'    => __( 'No posts are waiting. All caught up!', 'tangnest-thinking-quest' ),
			'empty_approved'   => __( 'No published posts yet.', 'tangnest-thinking-quest' ),
			'empty_hidden'     => __( 'No hidden posts.', 'tangnest-thinking-quest' ),
			'tShare'           => __( 'Publish', 'tangnest-thinking-quest' ),
			'tPostNote'        => __( 'Your post is shared with the class at once.', 'tangnest-thinking-quest' ),
			'approve'          => __( 'Approve', 'tangnest-thinking-quest' ),
			'hide'             => __( 'Hide', 'tangnest-thinking-quest' ),
			'unhide'           => __( 'Unhide', 'tangnest-thinking-quest' ),
			'approved'         => __( 'Approved: the class can see this post now.', 'tangnest-thinking-quest' ),
			'hidden'           => __( 'Hidden from the class.', 'tangnest-thinking-quest' ),
			'unhidden'         => __( 'Shared with the class again.', 'tangnest-thinking-quest' ),
			'changed'          => __( 'This post was already changed. The list is up to date now.', 'tangnest-thinking-quest' ),
			'hideReply'        => __( 'Hide reply', 'tangnest-thinking-quest' ),
			'hiddenTag'        => __( 'Hidden', 'tangnest-thinking-quest' ),
			'replyHidden'      => __( 'The reply is hidden from the class.', 'tangnest-thinking-quest' ),
		);
	}
}
