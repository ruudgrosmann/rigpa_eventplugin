module Opleverutils

	def rewrite_file_met_aangepaste_data (file)
		verbose( "rewrite_file [#{file}]", 4)
		begin
			data = ''
			File.open( file, 'r') do |f|
				data = f.read
				verbose( "data is [#{data}]", 5)
			end
			yield( data) if block_given?
			File.open( file, 'w') do |f|
				f.puts data
			end
		rescue Errno::ENOENT
			stderr( "invoerfile '#{file}' niet gevonden")
		rescue => exp
			$stderr.puts( "exeption '#{exp}' (#{exp.class})")
			exit -1
		end
	end

	def vervang_tag_in_file (file, tagnaam, string)
		verbose( "vervang_tag_in_file [#{tagnaam}][#{string}]", 4)
		rewrite_file_met_aangepaste_data	( file) do |data|
			data.sub!( /(\$#{tagnaam})(:.*?)?\$/, "\\1: #{string}$")
		end
	end

	def vervang_tekst_in_xml (file, tagnaam, string)
		verbose( "vervang_tekst_in_xml [#{tagnaam}][#{string}]", 4)
		rewrite_file_met_aangepaste_data	( file) do |data|
			data.sub!( /(<#{tagnaam}>).*?(<\/#{tagnaam}>)/, "\\1#{string}\\2")
		end
	end

	def is_alles_ingecheckt_in_git?
		ok = false
		if system 'git diff --cached --quiet'
			verbose( 'clean working tree', 1)
			if system 'git diff --quiet'
				verbose( 'nothing to be committed', 1)
				ok = true
			else
				verbose( 'changes to be committed', 1)
			end
		else
			verbose( 'changes not staged for commit', 1)
		end
		ok
	end

	def bestaat_tag_al_in_git? tagnaam
		`git tag -l #{tagnaam}`.length > 0
	end

	# verander_revisienaam_en_amend_in_git verandert in het genoemde bestand
	# het element met de optioneel opgegeven naam (anders element 'naam') in
	# de opgegeven tagnaam
	#   Gebruik:
	#   verander_revisienaam_en_amend_in_git( '/tmp/versie.xml', '1.0.3')
	#   verander_revisienaam_en_amend_in_git( '/tmp/versie.xml', '1.1.3', 'rev')
	def verander_revisienaam_en_amend_in_git (file, releasenaam,
												tagnaam = 'naam', xml = true)
		if (xml)
			vervang_tekst_in_xml( file, tagnaam, releasenaam)
		else
			vervang_tag_in_file( file, tagnaam, releasenaam)
		end
		system "git add #{file}"
		system "git commit --amend -C HEAD"
		system "git tag " + releasenaam
	end

	def mmdd (date = Date.today)
		date.strftime '%m%d'
	end
end
