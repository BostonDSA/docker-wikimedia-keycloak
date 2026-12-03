FROM docker.io/library/mediawiki:1.47.0

RUN apt-get update \
	&& apt-get install -y --no-install-recommends ghostscript poppler-utils \
	&& rm -rf /var/lib/apt/lists/*

# REL1_47 branch heads for these, pinned so rebuilds don't pick up new commits.
# e.g. https://github.com/wikimedia/mediawiki-extensions-DeleteBatch/tree/REL1_47
# (same for InviteSignup and LookupUser, the github repos are mirrors of gerrit)
RUN set -e; cd extensions; \
	for ext in DeleteBatch:9050e6c3b8209ac7da3db045f553ec1296f4f1be \
		InviteSignup:e99fa043e8de77d5a6e3086385f7853b561630cd \
		LookupUser:859f82507fb7d9d1928eaa3299737850a344111c; do \
		name=${ext%%:*}; sha=${ext#*:}; \
		git init -q $name; \
		git -C $name fetch -q --depth 1 https://gerrit.wikimedia.org/r/mediawiki/extensions/$name $sha; \
		git -C $name checkout -q FETCH_HEAD; \
		rm -rf $name/.git; \
	done; \
	curl -fsSL https://github.com/StarCitizenWiki/mediawiki-extensions-EmbedVideo/archive/refs/tags/v4.2.0.tar.gz \
		| tar xz && mv mediawiki-extensions-EmbedVideo-4.2.0 EmbedVideo

COPY extensions/PluggableAuth extensions/PluggableAuth
COPY extensions/OpenIDConnect extensions/OpenIDConnect
COPY extensions/DSALogin extensions/DSALogin
COPY wiki-production/logo128.png resources/assets/logo128.png
COPY wiki-production/apache.conf /etc/apache2/sites-available/000-default.conf

RUN a2enmod headers && mkdir /var/www/wiki && ln -s /var/www/html /var/www/wiki/w \
	&& sed -i 's/^Listen 80$/Listen 127.0.0.1:8090/' /etc/apache2/ports.conf
